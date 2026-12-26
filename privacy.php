<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$appName = (string) config('app.name', 'Sports League Platform');
$pageTitle = 'Privacy Policy · ' . $appName;
$pageDescription = 'How ' . $appName . ' collects, uses and protects personal information.';

include __DIR__ . '/includes/public_header.php';
?>
<div id="main" class="container legal-page">
  <h2>Privacy Policy</h2>
  <p class="legal-updated">Sample policy template. Review and adapt it with qualified legal counsel before operating a live service.</p>

  <h3>1. Overview</h3>
  <p><?= e($appName) ?> respects your privacy. This policy explains what information we collect, why we collect it, and the choices available to you.</p>

  <h3>2. Information You Provide</h3>
  <ul>
    <li><strong>Account details:</strong> username, e-mail address, phone number and social page URL.</li>
    <li><strong>Payout details:</strong> beneficiary name, bank account, IFSC or SWIFT code, tax identifier, wallet or UPI ID, and the documents you upload for verification.</li>
    <li><strong>Messages:</strong> the content of messages you send to the team and the contact form on this website.</li>
  </ul>

  <h3>3. Information Collected Automatically</h3>
  <ul>
    <li>Session data and a security token stored in a first-party cookie so that sign-in and forms work safely.</li>
    <li>Limited technical information such as IP address and last sign-in time, used for account security.</li>
    <li>Aggregated pageview and engagement statistics reported for your tracking links.</li>
  </ul>

  <h3>4. How Information Is Used</h3>
  <ul>
    <li>To review and manage publisher accounts and campaign access.</li>
    <li>To calculate earnings and process payouts.</li>
    <li>To respond to enquiries and provide support.</li>
    <li>To detect and prevent fraud, abuse and security incidents.</li>
  </ul>

  <h3>5. Sharing</h3>
  <p>We do not sell personal information. Information is shared only with service providers needed to operate the platform (for example hosting and payment processing), when required by law, or with your consent.</p>

  <h3>6. Data Retention</h3>
  <p>Account and payout records are kept while your account is active and afterwards where required for accounting or legal obligations. When you request account deletion, your contact details are removed and the account is closed; anonymised earning records may be retained for financial reporting.</p>

  <h3>7. Security</h3>
  <p>Passwords are stored as salted one-way hashes. Uploaded verification documents are kept outside the public web root and are accessible only to you and platform administrators. No method of transmission or storage is completely secure, so please use a unique password for this account.</p>

  <h3>8. Your Choices</h3>
  <p>You can review and update your personal details from the dashboard at any time. You may request deletion of your account from the Personal Details page or by contacting the team.</p>

  <h3>9. Cookies</h3>
  <p>This Service uses only essential first-party cookies for session management and form security. The public pages do not load third-party analytics or chat widgets.</p>

  <h3>10. Children</h3>
  <p>The Service is not intended for anyone under the age of 13. We do not knowingly collect personal information from children.</p>

  <h3>11. Changes to This Policy</h3>
  <p>We may update this policy from time to time. The latest version will always be available on this page.</p>

  <h3>12. Contact</h3>
  <p>For privacy questions, please use the contact form on the <a href="<?= e(url('index.php#contact')) ?>">home page</a>.</p>
</div>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
