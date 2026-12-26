</main>

<footer id="footer">
  <div class="inner">
    <?= render_flash() ?>
    <h2 id="contact">Contact Us</h2>
    <form method="post" action="<?= e(url('contact.php')) ?>" class="contact-form">
      <?= csrf_field() ?>
      <div class="field half first">
        <label for="contact-name">Name</label>
        <input id="contact-name" name="name" type="text" maxlength="100" required placeholder="Your name">
      </div>
      <div class="field half">
        <label for="contact-email">Email</label>
        <input id="contact-email" name="email" type="email" maxlength="190" required placeholder="you@example.com">
      </div>
      <div class="field">
        <label for="contact-message">Message</label>
        <textarea id="contact-message" name="message" rows="6" maxlength="3000" required placeholder="How can we help?"></textarea>
      </div>
      <div class="field hp-field" aria-hidden="true">
        <label for="contact-website">Leave this field empty</label>
        <input id="contact-website" name="website" type="text" tabindex="-1" autocomplete="off">
      </div>
      <ul class="actions">
        <li><button type="submit" class="button alt">Send Message</button></li>
      </ul>
    </form>

    <div class="copyright">
      &copy; <?= date('Y') ?> <a href="<?= e(url('index.php')) ?>"><?= e($appName) ?></a>. All rights reserved.
    </div>
  </div>
</footer>

<script src="<?= e(url('assets/js/jquery.min.js')) ?>"></script>
<script src="<?= e(url('assets/js/skel.min.js')) ?>"></script>
<script src="<?= e(url('assets/js/jquery.scrollex.min.js')) ?>"></script>
<script src="<?= e(url('assets/js/jquery.scrolly.min.js')) ?>"></script>
<script src="<?= e(url('assets/js/util.js')) ?>"></script>
<script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>
