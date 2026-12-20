<?php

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

$search = trim((string)($_GET['q'] ?? ''));
$results = [];
if ($search !== '') {
    $like = '%' . zen_db_input($search) . '%';
    $rs = $db->Execute(
        "SELECT p.products_id, p.products_model, p.products_barcode, p.products_price,
                p.products_status, pd.products_name
           FROM " . TABLE_PRODUCTS . " p
           LEFT JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd
             ON pd.products_id = p.products_id AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
          WHERE pd.products_name LIKE '" . $like . "'
             OR p.products_model LIKE '" . $like . "'
             OR p.products_barcode LIKE '" . $like . "'
          ORDER BY pd.products_name
          LIMIT 50"
    );
    while (!$rs->EOF) {
        $results[] = $rs->fields;
        $rs->MoveNext();
    }
}

$labels = [];
$sizeKey = 'avery5160';
$copies = 1;
$showName = $showModel = true;
$showPrice = false;
$useModel = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['securityToken'])
        || !hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)$_POST['securityToken'])) {
        $messageStack->add_session('Security token mismatch. Please try again.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_BARCODE_LABELS));
    }
    $sizeKey = isset($labelSizes[$_POST['size'] ?? '']) ? $_POST['size'] : 'avery5160';
    $copies = max(1, min(100, (int)($_POST['copies'] ?? 1)));
    $showName = !empty($_POST['show_name']);
    $showModel = !empty($_POST['show_model']);
    $showPrice = !empty($_POST['show_price']);
    $useModel = !empty($_POST['use_model']);
    $ids = array_values(array_unique(array_map('intval', (array)($_POST['ids'] ?? []))));
    $ids = array_filter($ids, fn($id) => $id > 0);
    if ($ids) {
        $rs = $db->Execute(
            "SELECT p.products_id, p.products_model, p.products_barcode, p.products_price,
                    pd.products_name
               FROM " . TABLE_PRODUCTS . " p
               LEFT JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd
                 ON pd.products_id = p.products_id AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
              WHERE p.products_id IN (" . implode(',', $ids) . ")"
        );
        $byId = [];
        while (!$rs->EOF) {
            $byId[(int)$rs->fields['products_id']] = $rs->fields;
            $rs->MoveNext();
        }
        foreach ($ids as $id) {
            if (!isset($byId[$id])) {
                continue;
            }
            $product = $byId[$id];
            $code = trim((string)($product['products_barcode'] ?? ''));
            if (($code === '' || $code === '0') && $useModel) {
                $code = trim((string)$product['products_model']);
            }
            if ($code === '' || $code === '0') {
                continue;
            }
            $product['label_code'] = $code;
            for ($i = 0; $i < $copies; $i++) {
                $labels[] = $product;
            }
        }
    }
    if (!$labels) {
        $messageStack->add('No labels generated — tick at least one product with a barcode (or allow model-number labels).', 'warning');
    }
}
$size = $labelSizes[$sizeKey];
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>Barcode Labels</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
<style>
.zenx-label-sheet { display:grid; grid-template-columns:repeat(<?php echo (int)$size['cols']; ?>, <?php echo $size['w']; ?>); gap:0; }
.zenx-label { width:<?php echo $size['w']; ?>; height:<?php echo $size['h']; ?>; padding:0.06in 0.12in; box-sizing:border-box; overflow:hidden; text-align:center; font-family:Arial,Helvetica,sans-serif; page-break-inside:avoid; }
.zenx-label .lname { font-size:<?php echo $size['font']; ?>; font-weight:bold; line-height:1.15; max-height:2.3em; overflow:hidden; }
.zenx-label .lmodel, .zenx-label .lprice { font-size:<?php echo $size['font']; ?>; line-height:1.2; }
.zenx-label .lcode { font-size:<?php echo $size['font']; ?>; letter-spacing:0.08em; line-height:1.2; }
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
<h1>zenX Barcode Labels</h1>
<p>Search for products, tick the ones to label, pick a label size, then generate and print.
Barcodes come from each product's Barcode field (the same code POS scanning reads) and print as Code 128.</p>

<form method="get" action="<?php echo zen_href_link(FILENAME_ZENX_BARCODE_LABELS); ?>" class="form-inline" style="margin-bottom:15px">
  <input type="hidden" name="cmd" value="zenx_barcode_labels">
  <label for="q">Search name, model or barcode:</label>
  <input type="text" name="q" id="q" value="<?php echo zenx_bl_e($search); ?>" class="form-control" style="min-width:280px">
  <button type="submit" class="btn btn-primary">Search</button>
</form>

<?php if ($search !== '' && !$results) { ?>
<div class="alert alert-warning">No products match &ldquo;<?php echo zenx_bl_e($search); ?>&rdquo;.</div>
<?php } ?>

<?php if ($results) { ?>
<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_BARCODE_LABELS); ?>">
<input type="hidden" name="securityToken" value="<?php echo zenx_bl_e($_SESSION['securityToken'] ?? ''); ?>">
<div class="panel panel-default"><div class="panel-heading"><strong>Products</strong></div>
<table class="table table-striped">
<thead><tr><th></th><th>Product</th><th>Model</th><th>Barcode</th><th>Status</th></tr></thead>
<tbody>
<?php foreach ($results as $row) { ?>
<tr>
  <td><input type="checkbox" name="ids[]" value="<?php echo (int)$row['products_id']; ?>"></td>
  <td><?php echo zenx_bl_e($row['products_name']); ?></td>
  <td><?php echo zenx_bl_e($row['products_model']); ?></td>
  <td><?php echo zenx_bl_e(trim((string)($row['products_barcode'] ?? '')) !== '' ? $row['products_barcode'] : '— none —'); ?></td>
  <td><?php echo ((int)$row['products_status'] === 1) ? 'Active' : 'Disabled'; ?></td>
</tr>
<?php } ?>
</tbody></table></div>

<div class="panel panel-default"><div class="panel-heading"><strong>Label options</strong></div><div class="panel-body">
  <div class="form-group">
    <label for="size">Label size</label>
    <select name="size" id="size" class="form-control" style="max-width:420px">
      <?php foreach ($labelSizes as $key => $option) { ?>
      <option value="<?php echo zenx_bl_e($key); ?>"<?php echo $key === $sizeKey ? ' selected' : ''; ?>><?php echo zenx_bl_e($option['label']); ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="form-group">
    <label for="copies">Copies per product</label>
    <input type="number" name="copies" id="copies" value="<?php echo (int)$copies; ?>" min="1" max="100" class="form-control" style="max-width:120px">
  </div>
  <div class="checkbox"><label><input type="checkbox" name="show_name" value="1"<?php echo $showName ? ' checked' : ''; ?>> Show product name</label></div>
  <div class="checkbox"><label><input type="checkbox" name="show_model" value="1"<?php echo $showModel ? ' checked' : ''; ?>> Show model</label></div>
  <div class="checkbox"><label><input type="checkbox" name="show_price" value="1"<?php echo $showPrice ? ' checked' : ''; ?>> Show price</label></div>
  <div class="checkbox"><label><input type="checkbox" name="use_model" value="1"<?php echo $useModel ? ' checked' : ''; ?>> Use model number as barcode when product has no barcode</label></div>
  <button type="submit" class="btn btn-primary">Generate labels</button>
</div></div>
</form>
<?php } ?>

<?php if ($labels) { ?>
<h2><?php echo count($labels); ?> label(s) — <?php echo zenx_bl_e($size['label']); ?></h2>
<p><button type="button" class="btn btn-success" onclick="window.print()">Print labels</button></p>
<div class="zenx-label-sheet">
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
