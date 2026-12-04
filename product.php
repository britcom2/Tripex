<?php
require __DIR__ . '/includes/bootstrap.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$p = $slug !== '' ? q(product_select() . ' WHERE p.slug = ? AND p.is_active = 1 LIMIT 1', [$slug])->fetch() : false;
if (!$p) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    include __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container empty"><h1>Product not found</h1><p><a class="btn btn-primary" href="' . e(url('products')) . '">Back to products</a></p></div></section>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$sent = false;
$errors = [];
$whatsappAvailable = (bool)preg_match('/\d{7,}/', preg_replace('/\D/', '', setting('whatsapp')));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_POST['subject'] = 'Enquiry: ' . $p['name'];
  $channel = ($_POST['channel'] ?? 'whatsapp') === 'email' ? 'email' : 'whatsapp';
  if ($channel === 'whatsapp' && !preg_match('/\d{7,}/', preg_replace('/\D/', '', setting('whatsapp')))) {
    $errors[] = 'WhatsApp enquiries are unavailable right now. Please contact us by phone or email.';
    $sent = false;
  } elseif ($channel === 'whatsapp' && !is_valid_kenya_phone((string)($_POST['phone'] ?? ''))) {
    $errors[] = 'Enter a valid Kenyan mobile number in the format +254 7XX XXX XXX or +254 1XX XXX XXX.';
    $sent = false;
  } elseif ($channel === 'email' && !filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Enter a valid email address so we can reply.';
    $sent = false;
  } else {
    list($sent, $errors) = handle_enquiry((int)$p['id']);
  }
    if ($sent) {
    if ($channel === 'whatsapp') {
      $name = trim((string)$_POST['name']);
      $message = "Hello, I am {$name}. I sent an enquiry about {$p['name']} through the website.\n\n" . trim((string)$_POST['message']);
      redirect(whatsapp_link(setting('whatsapp'), $message));
    }
        flash('success', 'Thank you! Your enquiry has been sent. We will get back to you shortly.');
        redirect('product/' . $p['slug'] . '#enquire');
    }
} else {
    q('UPDATE products SET views = views + 1 WHERE id = ?', [$p['id']]);
}

$images = q('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order, id', [$p['id']])->fetchAll();
$related = q(product_select() . ' WHERE p.is_active = 1 AND p.category_id <=> ? AND p.id <> ? ORDER BY RAND() LIMIT 4', [$p['category_id'], $p['id']])->fetchAll();
$specs = parse_specs($p['specs']);

$pageTitle = $p['name'];
$metaDesc = excerpt((string)($p['short_description'] ?: $p['description']), 160);
$ogImage = $images ? ((!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . img_url($images[0]['filename'])) : '';
include __DIR__ . '/includes/header.php';
?>
<section class="page-banner">
  <div class="container">
    <h1><?= e($p['name']) ?></h1>
    <p class="crumbs"><a href="<?= e(url()) ?>">Home</a> / <a href="<?= e(url('products')) ?>">Products</a><?php if ($p['cat_slug']): ?> / <a href="<?= e(url('category/' . $p['cat_slug'])) ?>"><?= e($p['cat_name']) ?></a><?php endif; ?></p>
  </div>
</section>
<section class="section">
  <div class="container">
    <?= flash_render() ?>
    <div class="product-detail">
      <div class="gallery">
        <div class="gallery-main" aria-label="Swipe to view product images">
          <div class="gallery-track">
            <?php if ($images): ?>
              <?php foreach ($images as $index => $im): ?>
                <figure class="gallery-slide" id="product-image-<?= $index + 1 ?>">
                  <img src="<?= e(img_url($im['filename'])) ?>"<?= img_srcset_attr($im['filename'], '(max-width: 700px) 92vw, 52vw') ?> alt="<?= e($p['name']) ?><?= $index ? ' image ' . ($index + 1) : '' ?>">
                </figure>
              <?php endforeach; ?>
            <?php else: ?>
              <figure class="gallery-slide"><img src="<?= e(img_url(null)) ?>" alt="<?= e($p['name']) ?>"></figure>
            <?php endif; ?>
          </div>
        </div>
        <?php if (count($images) > 1): ?>
          <div class="thumbs">
            <?php foreach ($images as $index => $im): ?>
              <a href="#product-image-<?= $index + 1 ?>" aria-label="View image <?= $index + 1 ?> of <?= count($images) ?>"><img loading="lazy" src="<?= e(img_url($im['filename'])) ?>"<?= img_srcset_attr($im['filename'], '(max-width: 700px) 92vw, 52vw') ?> alt="<?= e($p['name']) ?>"></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="info">
        <?php if ($p['cat_name']): ?><span class="cat"><?= e($p['cat_name']) ?></span><?php endif; ?>
        <h2><?= e($p['name']) ?></h2>
        <div class="price-big"><?= price_html($p) ?></div>
        <p class="stock stock-<?= e($p['stock_status']) ?>"><?= e(stock_label($p['stock_status'])) ?><?= $p['sku'] ? ' &middot; SKU: ' . e($p['sku']) : '' ?></p>
        <?php if ($p['short_description']): ?><p class="lead"><?= e($p['short_description']) ?></p><?php endif; ?>
        <form method="post" action="<?= e(url('quote.php')) ?>" class="product-quote-add">
          <?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
          <button class="btn btn-primary" type="submit">Add to quote list</button>
        </form>
        <a class="btn btn-outline" href="#enquire">Ask about this product</a>
        <?php $wa = preg_replace('/\D/', '', setting('whatsapp')); if ($wa): ?>
          <a class="btn btn-outline" href="<?= e(url('contact.php?via=whatsapp&product_id=' . (int)$p['id'])) ?>">Enquire via WhatsApp</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="detail-tabs">
      <?php if ($p['description']): ?>
        <div><h3>Description</h3><div class="prose"><?= nl2br(e($p['description'])) ?></div></div>
      <?php endif; ?>
      <?php if ($specs): ?>
        <div><h3>Specifications</h3>
          <table class="specs"><?php foreach ($specs as $s): ?><tr><th><?= e($s[0]) ?></th><td><?= e($s[1]) ?></td></tr><?php endforeach; ?></table>
        </div>
      <?php endif; ?>
    </div>

    <div class="enquiry-box" id="enquire">
      <div class="enquiry-panel-heading"><span class="about-kicker">A considered start</span><h3>Enquire about this product</h3><p>Ask a question or get help choosing the right finish for your space.</p></div>
      <?php foreach ($errors as $er): ?><div class="alert alert-error" role="alert" tabindex="-1"><?= e($er) ?></div><?php endforeach; ?>
      <form method="post" class="form enquiry-form" data-enquiry-form>
        <?= csrf_field() ?>
        <div class="field-hp"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
        <fieldset class="enquiry-channels">
          <legend>How should we respond?</legend>
          <div class="enquiry-channel-options">
            <label class="enquiry-channel-card enquiry-channel-whatsapp"><input type="radio" name="channel" value="whatsapp" data-enquiry-channel <?= ($_POST['channel'] ?? 'whatsapp') !== 'email' ? 'checked' : '' ?>><span class="enquiry-channel-icon" aria-hidden="true">W</span><span class="enquiry-channel-copy"><strong>WhatsApp</strong><small>Continue to WhatsApp</small></span><span class="enquiry-channel-check" aria-hidden="true"></span></label>
            <label class="enquiry-channel-card"><input type="radio" name="channel" value="email" data-enquiry-channel <?= ($_POST['channel'] ?? '') === 'email' ? 'checked' : '' ?>><span class="enquiry-channel-icon" aria-hidden="true">@</span><span class="enquiry-channel-copy"><strong>Email</strong><small>We will reply by email</small></span><span class="enquiry-channel-check" aria-hidden="true"></span></label>
          </div>
        </fieldset>
        <div class="row enquiry-fields">
          <label>Your name <span class="required-mark">*</span><input name="name" autocomplete="name" maxlength="120" required value="<?= e($_POST['name'] ?? '') ?>" placeholder="e.g. Alex"></label>
          <label data-phone-field>Phone / WhatsApp <span class="required-mark">*</span><input name="phone" autocomplete="tel" inputmode="tel" maxlength="40" required value="<?= e($_POST['phone'] ?? '') ?>" placeholder="+254 7XX XXX XXX" aria-describedby="enquiry-phone-help"><small class="field-help" id="enquiry-phone-help">Format: +254 7XX XXX XXX or +254 1XX XXX XXX.</small></label>
          <label data-enquiry-email-field hidden>Email address <span class="required-mark">*</span><input type="email" name="email" autocomplete="email" maxlength="190" value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com"></label>
        </div>
        <label class="enquiry-message-field">Your message <span class="required-mark">*</span><textarea name="message" rows="4" maxlength="5000" required placeholder="What would you like to know about this product?"><?= e($_POST['message'] ?? 'I would like a quote for ' . $p['name'] . '. Area needed (m²): ') ?></textarea></label>
        <p class="enquiry-channel-note" aria-live="polite"><?= $whatsappAvailable ? 'After saving your enquiry, we’ll open WhatsApp with your message ready. Tap Send there to complete it.' : 'WhatsApp enquiries are unavailable right now. Please contact us by phone or email.' ?></p>
        <div class="enquiry-submit-row"><button class="btn btn-primary enquiry-submit" type="submit" data-enquiry-submit><span>Continue to WhatsApp</span><span aria-hidden="true">&rarr;</span></button><span class="enquiry-submit-note"><span aria-hidden="true">&#128274;</span> Your details are only used to respond to you.</span></div>
      </form>
    </div>

    <?php if ($related): ?>
      <div class="section-head mt"><h2>Related Products</h2></div>
      <div class="grid grid-4"><?php foreach ($related as $r) { echo product_card($r); } ?></div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
