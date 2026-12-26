<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$appName = (string) config('app.name', 'Sports League Platform');
$pageTitle = 'Terms and Conditions · ' . $appName;
$pageDescription = 'Terms and conditions for publishers using ' . $appName . '.';

include __DIR__ . '/includes/public_header.php';
?>
<div id="main" class="container legal-page">
  <h2>Terms and Conditions</h2>
  <p class="legal-updated">Sample policy template. Review and adapt it with qualified legal counsel before operating a live service.</p>

  <h3>1. Acceptance of Terms</h3>
  <p>By creating an account or using <?= e($appName) ?> (the "Service"), you agree to these Terms and Conditions. If you use the Service on behalf of a company or other organisation, you confirm that you are authorised to accept these terms on its behalf.</p>

  <h3>2. What the Service Does</h3>
  <p><?= e($appName) ?> is a publisher platform for sports content. Registered publishers receive personal tracking links for approved campaigns, can share those links with their audience, and can view estimated earnings and payout records in their dashboard.</p>

  <h3>3. Publisher Requirements</h3>
  <ul>
    <li>All information you provide during registration must be accurate, complete and kept up to date.</li>
    <li>You are responsible for the channels where you share campaign links and for complying with their rules.</li>
    <li>Accounts are reviewed by an administrator. We may approve, reject, suspend or close an account at any time.</li>
  </ul>

  <h3>4. Account Security</h3>
  <ul>
    <li>Passwords are stored only as one-way hashes. Keep your password confidential and do not share your account.</li>
    <li>You are responsible for all activity that occurs under your account.</li>
    <li>Notify the team immediately if you believe your account has been accessed without authorisation.</li>
  </ul>

  <h3>5. Programme Rules</h3>
  <ul>
    <li>Do not spam links or mislead your audience about the destination of a link.</li>
    <li>Do not alter campaign titles, images or descriptions in a way that misrepresents the content.</li>
    <li>Automated, incentivised or fraudulent traffic is not permitted. Only valid pageviews are counted.</li>
    <li>Repeated clicks from the same visitor in a single day may be counted only once.</li>
    <li>Accounts that breach these rules may be suspended and unpaid balances may be withheld pending review.</li>
  </ul>

  <h3>6. Earnings and Payouts</h3>
  <ul>
    <li>Earnings are estimated as valid pageviews divided by one thousand, multiplied by the RPM rate shown on your dashboard.</li>
    <li>An administrator may apply a deduction percentage to an account where traffic quality requires it; the deduction is reflected in your dashboard figures.</li>
    <li>Payouts are processed on a weekly schedule through the bank, UPI or wallet details you provide.</li>
    <li>You are responsible for the accuracy of your payout details and for any taxes that apply to your earnings.</li>
  </ul>

  <h3>7. Content and Intellectual Property</h3>
  <p>Campaign content remains the property of its respective owners. You may not copy, resell or redistribute campaign content except as needed to promote campaign links. The Service's software and design remain the property of their respective authors and licensors.</p>

  <h3>8. Limitation of Liability</h3>
  <p>The Service is provided on an "as is" and "as available" basis without warranties of any kind. To the fullest extent permitted by law, we are not liable for indirect or consequential losses arising from your use of the Service.</p>

  <h3>9. Changes to These Terms</h3>
  <p>We may update these terms from time to time. Material changes will be announced in the Service. Continued use after a change takes effect constitutes acceptance of the revised terms.</p>

  <h3>10. Contact</h3>
  <p>Questions about these terms can be sent through the contact form on the <a href="<?= e(url('index.php#contact')) ?>">home page</a>.</p>
</div>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
