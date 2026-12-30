<?php
if (!defined('IS_ADMIN_FLAG') && !is_file('includes/application_top.php')) { die('Illegal Access'); }

// Legacy function-name aliases (pre-rename) for companion code.
if (!function_exists('jns_bl_e')) { function jns_bl_e($value) { return zenx_bl_e($value); } }
if (!function_exists('jns_bl_patterns')) { function jns_bl_patterns() { return zenx_bl_patterns(); } }
if (!function_exists('jns_bl_svg')) { function jns_bl_svg(string $code, string $height = '0.42in') { return zenx_bl_svg($code, $height); } }
/** Catalog > zenX Barcode Labels. Print Code 128 labels from products_barcode. */
require 'includes/application_top.php';
global $db, $messageStack;

function zenx_bl_e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Code 128 bar/space width patterns, values 0-106 (106 = stop). */
function zenx_bl_patterns(): array
{
    static $patterns = null;
    if ($patterns === null) {
        $patterns = explode(' ', '212222 222122 222221 121223 121322 131222 122213 122312 132212 221213 221312 231212 112232 122132 122231 113222 123122 123221 223211 221132 221231 213212 223112 312131 311222 321122 321221 312212 322112 322211 212123 212321 232121 111323 131123 131321 112313 132113 132311 211313 231113 231311 112133 112331 132131 113123 113321 133121 313121 211331 231131 213113 213311 213131 311123 311321 331121 312113 312311 332111 314111 221411 431111 111224 111422 121124 121421 141122 141221 112214 112412 122114 122411 142112 142211 241211 221114 413111 241112 134111 111242 121142 121241 114212 124112 124211 411212 421112 421211 212141 214121 412121 111143 111341 131141 114113 114311 411113 411311 113141 114131 311141 411131 211412 211214 211232 2331112');
    }
    return $patterns;
}

/** Render a Code 128 barcode as inline SVG. Numeric even-length codes use subset C. */
function zenx_bl_svg(string $code, string $height = '0.42in'): string
{
    $code = trim($code);
    if ($code === '') {
        return '';
    }
    if (ctype_digit($code) && strlen($code) % 2 === 0 && strlen($code) >= 6) {
        $values = [105];
        for ($i = 0; $i < strlen($code); $i += 2) {
            $values[] = (int)substr($code, $i, 2);
        }
    } else {
        $values = [104];
        foreach (str_split($code) as $char) {
            $ord = ord($char);
            $values[] = ($ord >= 32 && $ord <= 126) ? $ord - 32 : 0;
        }
    }
    $checksum = $values[0];
    foreach (array_slice($values, 1) as $i => $value) {
        $checksum += $value * ($i + 1);
    }
    $values[] = $checksum % 103;
    $values[] = 106;

    $patterns = zenx_bl_patterns();
    $quiet = 10;
    $x = $quiet;
    $rects = '';
    foreach ($values as $value) {
        $pattern = $patterns[$value];
        $bar = true;
        foreach (str_split($pattern) as $width) {
            $width = (int)$width;
            if ($bar) {
                $rects .= '<rect x="' . $x . '" y="0" width="' . $width . '" height="100"/>';
            }
            $x += $width;
            $bar = !$bar;
        }
    }
    $total = $x + $quiet;
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $total . ' 100" '
        . 'preserveAspectRatio="none" style="width:100%;height:' . $height . ';display:block" '
        . 'role="img" aria-label="Barcode ' . zenx_bl_e($code) . '">'
        . '<rect x="0" y="0" width="' . $total . '" height="100" fill="#fff"/>'
        . '<g fill="#000">' . $rects . '</g></svg>';
}

$labelSizes = [
    'avery5160' => ['label' => 'Avery 5160 — 2-5/8" x 1" (30 per sheet)', 'w' => '2.625in', 'h' => '1in', 'cols' => 3, 'barcodeH' => '0.34in', 'font' => '8pt'],
    'avery5163' => ['label' => 'Avery 5163 — 4" x 2" (10 per sheet)', 'w' => '4in', 'h' => '2in', 'cols' => 2, 'barcodeH' => '0.7in', 'font' => '11pt'],
    'avery5164' => ['label' => 'Avery 5164 — 4" x 3-1/3" (6 per sheet)', 'w' => '4in', 'h' => '3.333in', 'cols' => 2, 'barcodeH' => '1in', 'font' => '13pt'],
    'thermal2x1' => ['label' => 'Thermal roll — 2" x 1"', 'w' => '2in', 'h' => '1in', 'cols' => 1, 'barcodeH' => '0.34in', 'font' => '8pt'],
    'thermal225' => ['label' => 'Thermal roll — 2.25" x 1.25"', 'w' => '2.25in', 'h' => '1.25in', 'cols' => 1, 'barcodeH' => '0.45in', 'font' => '9pt'],
    'thermal4x2' => ['label' => 'Thermal roll — 4" x 2"', 'w' => '4in', 'h' => '2in', 'cols' => 1, 'barcodeH' => '0.7in', 'font' => '11pt'],
];

// v1.1.0: persistent session queue. Queue survives searches so a mixed
// batch can be built up search by search, then printed in one run on
// whichever label type is picked at print time.
foreach ($labelSizes as $k => $s) {
    $labelSizes[$k]['perSheet'] = ['avery5160' => 30, 'avery5163' => 10, 'avery5164' => 6][$k] ?? 0;
}
if (!isset($_SESSION['zenx_barcode_queue']) || !is_array($_SESSION['zenx_barcode_queue'])) {
    $_SESSION['zenx_barcode_queue'] = [];
}
$queue = &$_SESSION['zenx_barcode_queue'];

$search = trim((string)($_GET['q'] ?? ''));
$catInput = trim((string)($_GET['cat'] ?? ''));
$catId = preg_match('/^(\d+)/', $catInput, $m) ? (int)$m[1] : 0;
$brandId = (int)($_GET['brand'] ?? 0);
$includeSubs = !isset($_GET['subs']) || !empty($_GET['subs']);
$keepParams = ['cmd' => 'zenx_barcode_labels', 'q' => $search, 'cat' => $catInput,
    'brand' => $brandId, 'subs' => $includeSubs ? 1 : 0];
$selfUrl = zen_href_link(FILENAME_ZENX_BARCODE_LABELS, http_build_query($keepParams));

$labels = [];
$skipped = 0;
$sizeKey = 'avery5160';
$offset = 0;
$showName = $showModel = true;
$showPrice = false;
$useModel = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['securityToken'])
        || !hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)$_POST['securityToken'])) {
        $messageStack->add_session('Security token mismatch. Please try again.', 'error');
        zen_redirect($selfUrl);
    }
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'add') {
        $qtyEach = max(1, min(500, (int)($_POST['add_qty'] ?? 1)));
        $ids = array_filter(array_unique(array_map('intval', (array)($_POST['ids'] ?? []))), fn($id) => $id > 0);
        foreach ($ids as $id) {
            $queue[$id] = min(500, (int)($queue[$id] ?? 0) + $qtyEach);
        }
        $messageStack->add_session($ids
            ? count($ids) . ' product(s) added to the label queue.'
            : 'Nothing ticked — tick at least one product first.', $ids ? 'success' : 'warning');
        zen_redirect($selfUrl);
    }
    if ($action === 'queue_update' || $action === 'queue_remove' || $action === 'queue_clear') {
        if ($action === 'queue_clear') {
            $queue = [];
            $messageStack->add_session('Label queue cleared.', 'success');
        } elseif ($action === 'queue_remove') {
            unset($queue[(int)($_POST['remove_id'] ?? 0)]);
            $messageStack->add_session('Removed from the label queue.', 'success');
        } else {
            foreach ((array)($_POST['qty'] ?? []) as $id => $qty) {
                $id = (int)$id;
                $qty = (int)$qty;
                if ($qty <= 0) {
                    unset($queue[$id]);
                } elseif (isset($queue[$id])) {
                    $queue[$id] = min(500, $qty);
                }
            }
            $messageStack->add_session('Label queue quantities updated.', 'success');
        }
        zen_redirect($selfUrl);
    }
    if ($action === 'print') {
        $sizeKey = isset($labelSizes[$_POST['size'] ?? '']) ? $_POST['size'] : 'avery5160';
        $perSheet = (int)$labelSizes[$sizeKey]['perSheet'];
        $offset = $perSheet > 0 ? max(0, min($perSheet - 1, (int)($_POST['offset'] ?? 1) - 1)) : 0; // input is 1-based start label #
        $showName = !empty($_POST['show_name']);
        $showModel = !empty($_POST['show_model']);
        $showPrice = !empty($_POST['show_price']);
        $useModel = !empty($_POST['use_model']);
        if ($queue) {
            $rs = $db->Execute(
                "SELECT p.products_id, p.products_model, p.products_barcode, p.products_price,
                        pd.products_name
                   FROM " . TABLE_PRODUCTS . " p
                   LEFT JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd
                     ON pd.products_id = p.products_id AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
                  WHERE p.products_id IN (" . implode(',', array_map('intval', array_keys($queue))) . ")"
            );
            $byId = [];
            while (!$rs->EOF) {
                $byId[(int)$rs->fields['products_id']] = $rs->fields;
                $rs->MoveNext();
            }
            foreach ($queue as $id => $qty) {
                if (!isset($byId[(int)$id])) {
                    $skipped++;
                    continue;
                }
                $product = $byId[(int)$id];
                $code = trim((string)($product['products_barcode'] ?? ''));
                if (($code === '' || $code === '0') && $useModel) {
                    $code = trim((string)$product['products_model']);
                }
                if ($code === '' || $code === '0') {
                    $skipped++;
                    continue;
                }
                $product['label_code'] = $code;
                for ($i = 0; $i < (int)$qty && count($labels) < 5000; $i++) {
                    $labels[] = $product;
                }
            }
        }
        if (!$labels) {
            $messageStack->add('No labels generated — the queue is empty, or queued products have no barcode (tick "Use model number" to label those).', 'warning');
        } elseif ($skipped > 0) {
            $messageStack->add($skipped . ' queued product(s) skipped — no barcode. Tick "Use model number" to include them.', 'warning');
        }
    }
}
$size = $labelSizes[$sizeKey];

// Category list for the filter (id — name, type to search).
$categories = [];
$catParents = [];
$rs = $db->Execute(
    "SELECT c.categories_id, c.parent_id, cd.categories_name
       FROM " . TABLE_CATEGORIES . " c
       LEFT JOIN " . TABLE_CATEGORIES_DESCRIPTION . " cd
         ON cd.categories_id = c.categories_id AND cd.language_id = " . (int)$_SESSION['languages_id'] . "
      ORDER BY cd.categories_name"
);
while (!$rs->EOF) {
    $categories[] = $rs->fields;
    $catParents[(int)$rs->fields['categories_id']] = (int)$rs->fields['parent_id'];
    $rs->MoveNext();
}
$brands = [];
$rs = $db->Execute("SELECT manufacturers_id, manufacturers_name FROM " . TABLE_MANUFACTURERS . " ORDER BY manufacturers_name");
while (!$rs->EOF) {
    $brands[] = $rs->fields;
    $rs->MoveNext();
}

$results = [];
$searched = ($search !== '' || $catId > 0 || $brandId > 0);
if ($searched) {
    $where = [];
    $joins = '';
    if ($search !== '') {
        $like = "'%" . zen_db_input(addcslashes($search, '%_\\')) . "%'";
        $where[] = "(pd.products_name LIKE $like OR p.products_model LIKE $like OR p.products_barcode LIKE $like)";
    }
    if ($brandId > 0) {
        $where[] = "p.manufacturers_id = " . $brandId;
    }
    if ($catId > 0) {
        $catIds = [$catId];
        if ($includeSubs) {
            $children = [];
            foreach ($catParents as $cid => $pid) {
                $children[$pid][] = $cid;
            }
            $stack = [$catId];
            while ($stack) {
                $cur = array_pop($stack);
                foreach ($children[$cur] ?? [] as $child) {
                    $catIds[] = $child;
                    $stack[] = $child;
                }
            }
        }
        $joins = " JOIN " . TABLE_PRODUCTS_TO_CATEGORIES . " p2c ON p2c.products_id = p.products_id"
            . " AND p2c.categories_id IN (" . implode(',', array_unique($catIds)) . ")";
    }
    $rs = $db->Execute(
        "SELECT DISTINCT p.products_id, p.products_model, p.products_barcode, p.products_price,
                p.products_status, pd.products_name
           FROM " . TABLE_PRODUCTS . " p
           LEFT JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd
             ON pd.products_id = p.products_id AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
           $joins
          " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
          ORDER BY pd.products_name
          LIMIT 100"
    );
    while (!$rs->EOF) {
        $results[] = $rs->fields;
        $rs->MoveNext();
    }
}

// Queue product details for display.
$queueRows = [];
if ($queue) {
    $rs = $db->Execute(
        "SELECT p.products_id, p.products_model, p.products_barcode, p.products_price, pd.products_name
           FROM " . TABLE_PRODUCTS . " p
           LEFT JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd
             ON pd.products_id = p.products_id AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
          WHERE p.products_id IN (" . implode(',', array_map('intval', array_keys($queue))) . ")"
    );
    $byId = [];
    while (!$rs->EOF) {
        $byId[(int)$rs->fields['products_id']] = $rs->fields;
        $rs->MoveNext();
    }
    foreach ($queue as $id => $qty) {
        $row = $byId[(int)$id] ?? ['products_id' => (int)$id, 'products_name' => '(product deleted)',
            'products_model' => '', 'products_barcode' => '', 'products_price' => 0];
        $row['qty'] = (int)$qty;
        $queueRows[] = $row;
    }
}
$totalLabels = array_sum(array_map('intval', $queue));
// Preview sample: first queued item, else first search result, else a demo item.
$previewSample = $queueRows[0] ?? ($results[0] ?? [
    'products_name' => 'Sample Product Name', 'products_model' => 'SAMPLE-123',
    'products_barcode' => '012345678905', 'products_price' => 19.99]);
$previewSizes = [];
foreach ($labelSizes as $key => $opt) {
    $previewSizes[$key] = ['label' => $opt['label'], 'w' => (float)$opt['w'], 'h' => (float)$opt['h'],
        'cols' => (int)$opt['cols'], 'perSheet' => (int)$opt['perSheet'], 'font' => (float)$opt['font']];
}
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>Barcode Labels</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
<style>
.zenx-label-sheet { display:grid; grid-template-columns:repeat(<?php echo (int)$size['cols']; ?>, <?php echo $size['w']; ?>); gap:0; }
.zenx-label { width:<?php echo $size['w']; ?>; height:<?php echo $size['h']; ?>; padding:0.06in 0.12in; box-sizing:border-box; overflow:hidden; text-align:center; font-family:Arial,Helvetica,sans-serif; page-break-inside:avoid; background:#fff; color:#000; }
.zenx-label .lname { font-size:<?php echo $size['font']; ?>; font-weight:bold; line-height:1.15; max-height:2.3em; overflow:hidden; }
.zenx-label .lmodel, .zenx-label .lprice { font-size:<?php echo $size['font']; ?>; line-height:1.2; }
.zenx-label .lcode { font-size:<?php echo $size['font']; ?>; letter-spacing:0.08em; line-height:1.2; }
.zenx-bl-queueqty { width:80px; }
@media print {
  body * { visibility:hidden; }
  .zenx-label-sheet, .zenx-label-sheet * { visibility:visible; }
  .zenx-label-sheet { position:absolute; left:0; top:0; }
  @page { margin:0.25in; }
}
</style>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid">
<h1>zenX Barcode Labels <small>v1.1.2</small></h1>
<p>Search, tick products and <strong>Add to queue</strong> — the queue keeps everything while you search again,
so a mixed batch prints in one run. Set each quantity in the queue, pick the label type at print time
(Avery sheets or thermal roll), then <strong>Print queue</strong>.
Barcodes come from each product's Barcode field (the same code POS scanning reads) and print as Code 128.</p>

<form method="get" action="<?php echo zen_href_link(FILENAME_ZENX_BARCODE_LABELS); ?>" class="form-inline" style="margin-bottom:15px">
  <input type="hidden" name="cmd" value="zenx_barcode_labels">
  <label for="q">Search name, model or barcode:</label>
  <input type="text" name="q" id="q" value="<?php echo zenx_bl_e($search); ?>" class="form-control" style="min-width:240px">
  <label for="cat">Category:</label>
  <input type="text" name="cat" id="cat" list="zenx-bl-cats" value="<?php echo zenx_bl_e($catInput); ?>"
         placeholder="Type to pick a category" class="form-control" style="min-width:220px">
  <datalist id="zenx-bl-cats">
    <?php foreach ($categories as $cat) { ?>
    <option value="<?php echo (int)$cat['categories_id']; ?> — <?php echo zenx_bl_e($cat['categories_name']); ?>"></option>
    <?php } ?>
  </datalist>
  <label class="checkbox-inline"><input type="checkbox" name="subs" value="1"<?php echo $includeSubs ? ' checked' : ''; ?>> incl. subcategories</label>
  <label for="brand">Brand:</label>
  <select name="brand" id="brand" class="form-control">
    <option value="0">All brands</option>
    <?php foreach ($brands as $brand) { ?>
    <option value="<?php echo (int)$brand['manufacturers_id']; ?>"<?php echo (int)$brand['manufacturers_id'] === $brandId ? ' selected' : ''; ?>><?php echo zenx_bl_e($brand['manufacturers_name']); ?></option>
    <?php } ?>
  </select>
  <button type="submit" class="btn btn-primary">Search</button>
  <?php if ($searched) { ?><a class="btn btn-default" href="<?php echo zen_href_link(FILENAME_ZENX_BARCODE_LABELS); ?>">Clear filters</a><?php } ?>
</form>

<?php if ($searched && !$results) { ?>
<div class="alert alert-warning">No products match those filters.</div>
<?php } ?>

<?php if ($results) { ?>
<form method="post" action="<?php echo zenx_bl_e($selfUrl); ?>">
<input type="hidden" name="securityToken" value="<?php echo zenx_bl_e($_SESSION['securityToken'] ?? ''); ?>">
<input type="hidden" name="action" value="add">
<div class="panel panel-default"><div class="panel-heading"><strong>Products</strong>
<span class="text-muted">(first <?php echo count($results); ?> shown)</span></div>
<table class="table table-striped">
<thead><tr>
<th><input type="checkbox" id="zenx-bl-selectall" title="Select all on this page"></th>
<th>Product</th><th>Model</th><th>Barcode</th><th>Status</th><th>In queue</th></tr></thead>
<tbody>
<?php foreach ($results as $row) { $pid = (int)$row['products_id']; ?>
<tr>
  <td><input type="checkbox" class="zenx-bl-tick" name="ids[]" value="<?php echo $pid; ?>"></td>
  <td><?php echo zenx_bl_e($row['products_name']); ?></td>
  <td><?php echo zenx_bl_e($row['products_model']); ?></td>
  <td><?php echo zenx_bl_e(trim((string)($row['products_barcode'] ?? '')) !== '' ? $row['products_barcode'] : '— none —'); ?></td>
  <td><?php echo ((int)$row['products_status'] === 1) ? 'Active' : 'Disabled'; ?></td>
  <td><?php echo isset($queue[$pid]) ? '<span class="label label-info">' . (int)$queue[$pid] . '</span>' : ''; ?></td>
</tr>
<?php } ?>
</tbody></table>
<div class="panel-body form-inline">
  <label for="add_qty">Quantity each:</label>
  <input type="number" name="add_qty" id="add_qty" value="1" min="1" max="500" class="form-control" style="width:90px">
  <button type="submit" class="btn btn-primary">Add ticked to queue</button>
  <span class="text-muted">Adding a product already in the queue increases its quantity.</span>
</div></div>
</form>
<script>
document.getElementById('zenx-bl-selectall').addEventListener('change', function () {
  document.querySelectorAll('.zenx-bl-tick').forEach(function (box) { box.checked = this.checked; }, this);
});
</script>
<?php } ?>

<div class="panel panel-primary">
<div class="panel-heading"><strong>Label queue</strong> —
<?php echo count($queueRows); ?> product(s), <?php echo (int)$totalLabels; ?> label(s) total</div>
<form method="post" action="<?php echo zenx_bl_e($selfUrl); ?>">
<input type="hidden" name="securityToken" value="<?php echo zenx_bl_e($_SESSION['securityToken'] ?? ''); ?>">
<?php if (!$queueRows) { ?>
<div class="panel-body">Queue is empty. Search above, tick products, and Add ticked to queue.
The preview below uses <?php echo $results ? 'the first search result' : 'a sample product'; ?> until something is queued.</div>
<?php } else { ?>
<table class="table table-striped">
<thead><tr><th>Product</th><th>Model</th><th>Barcode</th><th>Quantity</th><th></th></tr></thead>
<tbody>
<?php foreach ($queueRows as $row) { $pid = (int)$row['products_id']; ?>
<tr>
  <td><?php echo zenx_bl_e($row['products_name']); ?></td>
  <td><?php echo zenx_bl_e($row['products_model']); ?></td>
  <td><?php echo zenx_bl_e(trim((string)($row['products_barcode'] ?? '')) !== '' ? $row['products_barcode'] : '— none —'); ?></td>
  <td><input type="number" class="form-control zenx-bl-queueqty" name="qty[<?php echo $pid; ?>]"
             value="<?php echo (int)$row['qty']; ?>" min="0" max="500"></td>
  <td><button type="submit" name="action" value="queue_remove" class="btn btn-danger btn-sm"
        onclick="this.form.remove_id.value='<?php echo $pid; ?>'">Remove</button></td>
</tr>
<?php } ?>
</tbody></table>
<input type="hidden" name="remove_id" value="">
<div class="panel-body">
  <button type="submit" name="action" value="queue_update" class="btn btn-default">Update quantities</button>
  <button type="submit" name="action" value="queue_clear" class="btn btn-warning"
          onclick="return confirm('Clear the whole label queue?')">Clear queue</button>
  <span class="text-muted">Quantity 0 removes the product. The queue stays until you clear it.</span>
</div>
<?php } ?>

<div class="panel-body" style="border-top:1px solid #ddd">
  <h4>Print the queue</h4>
  <div class="form-group">
    <label for="size">Label type</label>
    <select name="size" id="size" class="form-control" style="max-width:460px">
      <?php foreach ($labelSizes as $key => $option) { ?>
      <option value="<?php echo zenx_bl_e($key); ?>"<?php echo $key === $sizeKey ? ' selected' : ''; ?>><?php echo zenx_bl_e($option['label']); ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="form-group">
    <label for="offset">Start at label # on sheet (Avery partial sheet)</label>
    <input type="number" name="offset" id="offset" value="<?php echo (int)$offset + 1; ?>" min="1" max="30" class="form-control" style="max-width:120px">
    <span class="help-block">1 = top-left. Already used the first 5 labels on a 5160 sheet? Start at 6. Ignored for thermal rolls.</span>
  </div>
  <div class="checkbox"><label><input type="checkbox" id="zenx-bl-show_name" name="show_name" value="1"<?php echo $showName ? ' checked' : ''; ?>> Show product name</label></div>
  <div class="checkbox"><label><input type="checkbox" id="zenx-bl-show_model" name="show_model" value="1"<?php echo $showModel ? ' checked' : ''; ?>> Show model</label></div>
  <div class="checkbox"><label><input type="checkbox" id="zenx-bl-show_price" name="show_price" value="1"<?php echo $showPrice ? ' checked' : ''; ?>> Show price</label></div>
  <div class="checkbox"><label><input type="checkbox" id="zenx-bl-use_model" name="use_model" value="1"<?php echo $useModel ? ' checked' : ''; ?>> Use model number as barcode when product has no barcode</label></div>
  <div id="zenx-bl-preview" style="border:1px dashed #999;border-radius:6px;padding:12px;margin:12px 0;background:rgba(127,127,127,.08)">
    <strong>Label preview</strong> <span class="text-muted" id="zenx-bl-preview-note"></span>
    <div style="display:flex;gap:24px;flex-wrap:wrap;align-items:flex-start;margin-top:10px">
      <div>
        <div id="zenx-bl-preview-label" style="background:#fff;color:#000;border:1px solid #bbb;box-sizing:border-box;overflow:hidden;text-align:center;font-family:Arial,Helvetica,sans-serif;padding:4px 8px"></div>
        <div class="text-muted" id="zenx-bl-preview-dims" style="margin-top:4px"></div>
      </div>
      <div id="zenx-bl-preview-sheetwrap">
        <div id="zenx-bl-preview-sheet" style="display:grid;gap:2px"></div>
        <div class="text-muted" id="zenx-bl-preview-sheetnote" style="margin-top:4px"></div>
      </div>
    </div>
  </div>
  <button type="submit" name="action" value="print" class="btn btn-success btn-lg"<?php echo $queueRows ? '' : ' disabled'; ?>>Print queue</button>
</div>
</form>
</div>
<script>
(function () {
  var sizes = <?php echo json_encode($previewSizes); ?>;
  var sample = <?php echo json_encode([
      'name' => (string)($previewSample['products_name'] ?? ''),
      'model' => (string)($previewSample['products_model'] ?? ''),
      'barcode' => trim((string)($previewSample['products_barcode'] ?? '')),
      'price' => number_format((float)($previewSample['products_price'] ?? 0), 2),
      'svgBarcode' => zenx_bl_svg(trim((string)($previewSample['products_barcode'] ?? '')), '100%'),
      'svgModel' => zenx_bl_svg(trim((string)($previewSample['products_model'] ?? '')), '100%'),
  ]); ?>;
  var queued = <?php echo $queueRows ? 'true' : 'false'; ?>;
  function el(id) { return document.getElementById(id); }
  function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
  function render() {
    var key = el('size').value, s = sizes[key];
    var showName = el('zenx-bl-show_name').checked, showModel = el('zenx-bl-show_model').checked,
        showPrice = el('zenx-bl-show_price').checked, useModel = el('zenx-bl-use_model').checked;
    var code = sample.barcode, svg = sample.svgBarcode;
    if ((!code || code === '0') && useModel) { code = sample.model; svg = sample.svgModel; }
    var scale = Math.min(1.5, 430 / (s.w * 96));
    var box = el('zenx-bl-preview-label');
    box.style.width = (s.w * 96 * scale) + 'px';
    box.style.height = (s.h * 96 * scale) + 'px';
    box.style.fontSize = (s.font * scale) + 'pt';
    var html = '';
    if (showName) html += '<div style="font-weight:bold;line-height:1.15;max-height:2.3em;overflow:hidden">' + esc(sample.name) + '</div>';
    if (code && code !== '0') {
      html += '<div style="height:38%">' + svg.replace('height:100%', 'height:100%') + '</div>';
      html += '<div style="letter-spacing:.08em;line-height:1.2">' + esc(code) + '</div>';
    } else {
      html += '<div style="color:#b00;padding:8px 0">No barcode — tick "Use model number" or this item is skipped</div>';
    }
    if (showModel && sample.model !== code) html += '<div style="line-height:1.2">' + esc(sample.model) + '</div>';
    if (showPrice) html += '<div style="line-height:1.2">$' + esc(sample.price) + '</div>';
    box.innerHTML = html;
    el('zenx-bl-preview-note').textContent = queued ? '(first queued item)' : '(sample — queue is empty)';
    el('zenx-bl-preview-dims').textContent = s.label;
    // Sheet mini-grid / thermal note.
    var total = 0;
    document.querySelectorAll('.zenx-bl-queueqty').forEach(function (q) { total += Math.max(0, parseInt(q.value, 10) || 0); });
    var grid = el('zenx-bl-preview-sheet'), note = el('zenx-bl-preview-sheetnote');
    if (s.perSheet > 0) {
      var start = Math.max(1, Math.min(s.perSheet, parseInt(el('offset').value, 10) || 1));
      var offset = start - 1;
      grid.style.gridTemplateColumns = 'repeat(' + s.cols + ', 34px)';
      var cells = '';
      for (var i = 0; i < s.perSheet; i++) {
        var bg = i < offset ? '#999' : (i < offset + total ? '#2e7d32' : '#e0e0e0');
        var mark = i < offset ? '×' : (i < offset + total ? '▦' : '');
        cells += '<div style="width:34px;height:22px;background:' + bg + ';color:#fff;text-align:center;line-height:22px;border-radius:2px" title="Label ' + (i + 1) + '">' + mark + '</div>';
      }
      grid.innerHTML = cells;
      var sheets = total > 0 ? Math.ceil((offset + total) / s.perSheet) : 0;
      note.textContent = total + ' label(s), starting at #' + start + (sheets > 1 ? ' — ' + sheets + ' sheets' : ' — fits one sheet');
      el('offset').disabled = false;
    } else {
      grid.innerHTML = '<div style="width:70px;height:44px;background:#2e7d32;color:#fff;text-align:center;line-height:44px;border-radius:3px">▦</div>';
      note.textContent = 'Thermal roll — ' + total + ' label(s), one after another. Start position does not apply.';
      el('offset').disabled = true;
    }
  }
  ['size', 'offset', 'zenx-bl-show_name', 'zenx-bl-show_model', 'zenx-bl-show_price', 'zenx-bl-use_model']
    .forEach(function (id) { el(id).addEventListener('change', render); el(id).addEventListener('input', render); });
  document.querySelectorAll('.zenx-bl-queueqty').forEach(function (q) { q.addEventListener('input', render); });
  render();
})();
</script>

<?php if ($labels) { ?>
<h2><?php echo count($labels); ?> label(s) — <?php echo zenx_bl_e($size['label']); ?><?php echo $offset > 0 ? ' — starting at label #' . ($offset + 1) : ''; ?></h2>
<p><button type="button" class="btn btn-success" onclick="window.print()">Print labels</button></p>
<div class="zenx-label-sheet">
<?php for ($i = 0; $i < $offset; $i++) { ?><div class="zenx-label"></div><?php } ?>
<?php foreach ($labels as $label) { ?>
  <div class="zenx-label">
    <?php if ($showName) { ?><div class="lname"><?php echo zenx_bl_e($label['products_name']); ?></div><?php } ?>
    <?php echo zenx_bl_svg($label['label_code'], $size['barcodeH']); ?>
    <div class="lcode"><?php echo zenx_bl_e($label['label_code']); ?></div>
    <?php if ($showModel && $label['products_model'] !== $label['label_code']) { ?><div class="lmodel"><?php echo zenx_bl_e($label['products_model']); ?></div><?php } ?>
    <?php if ($showPrice) { ?><div class="lprice">$<?php echo number_format((float)$label['products_price'], 2); ?></div><?php } ?>
  </div>
<?php } ?>
</div>
<?php } ?>
</div>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
