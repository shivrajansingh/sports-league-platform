<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['uid'])) {
    redirect('dashboard.php');
}

$appName = (string) config('app.name', 'Sports League Platform');
$pageTitle = $appName . ' — Publisher rewards for sports content';
$pageDescription = 'Share sports campaign links with your audience, follow engagement in a clear dashboard and receive scheduled payouts with ' . $appName . '.';

include __DIR__ . '/includes/public_header.php';
?>

<section id="banner" class="bg-img" data-bg="banner5.jpg">
  <div class="inner">
    <header>
      <h1>Welcome to <?= e($appName) ?></h1>
      <p>Turn your sports audience into revenue with trackable campaign links.</p>
      <a href="<?= e(url('auth/register.php')) ?>" class="button alt">Get Started</a>
    </header>
  </div>
  <a href="#one" class="more">Learn more</a>
</section>

<section id="one" class="wrapper post gradient-a">
  <div class="inner">
    <article class="box">
      <header>
        <h2>Why Publishers Choose Us</h2>
      </header>
      <div class="content">
        <p><?= e($appName) ?> is built for social media admins, newsletter writers and website owners who want to engage their audience with sports content and earn from the traffic they already have. Create an account, get approved, pick a campaign and start sharing.</p>
      </div>
      <footer>
        <a href="<?= e(url('terms.php')) ?>" class="button alt">Read the Terms</a>
      </footer>
    </article>
  </div>
  <a href="#two" class="more">Learn more</a>
</section>

<section id="two" class="wrapper post gradient-b">
  <div class="inner">
    <article class="box">
      <header>
        <h2>What Makes Us Different</h2>
      </header>
      <div class="content">
        <p>Transparent numbers and dependable payouts, without hidden conditions.</p>
        <ol>
          <li>Earnings are calculated from valid pageviews and updated in your dashboard every day.</li>
          <li>A clear RPM rate is published on your dashboard, so you always know what a click is worth.</li>
          <li>Payouts are processed on a weekly schedule through your preferred bank, UPI or wallet details.</li>
          <li>No complicated minimums: every valid view is counted and credited to your balance.</li>
          <li>Direct messaging with the team whenever you have a question about a campaign or payout.</li>
        </ol>
      </div>
    </article>
  </div>
  <a href="#three" class="more">Learn more</a>
</section>

<section id="three" class="wrapper post gradient-c">
  <div class="inner">
    <article class="box">
      <header>
        <h2>How It Works</h2>
      </header>
      <div class="content">
        <p>Four simple steps stand between you and your first payout.</p>
        <ul>
          <li>
            <h3>Sign up</h3>
            <p>Create your publisher account with a few details. An administrator reviews every request before activation.</p>
          </li>
          <li>
            <h3>Pick a campaign</h3>
            <p>Browse the campaign library and generate a personal tracking link in one click.</p>
          </li>
          <li>
            <h3>Share the link</h3>
            <p>Post your link on your social channels, blog or newsletter. Every visitor is attributed to your account.</p>
          </li>
          <li>
            <h3>Get paid</h3>
            <p>Follow your earnings and payout status in the dashboard and add your payout details when you are ready.</p>
          </li>
        </ul>
      </div>
    </article>
  </div>
  <a href="#four" class="more">Learn more</a>
</section>

<section id="four" class="wrapper post gradient-d">
  <div class="inner">
    <article class="box">
      <header>
        <h2>Earn Without Writing Articles</h2>
      </header>
      <div class="content">
        <p>You do not need a newsroom to monetise sports fans. We handle the campaign content, tracking and payouts so you can focus on growing your community. Create your free account and explore the active campaigns today.</p>
      </div>
      <footer>
        <a href="<?= e(url('auth/register.php')) ?>" class="button alt">Create an Account</a>
      </footer>
    </article>
  </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
