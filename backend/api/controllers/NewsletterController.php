<?php

require_once __DIR__ . '/../config/database.php';

class NewsletterController {

    public function subscribe() {
        $name = isset($_POST['name']) ? $_POST['name'] : '';
        $email = isset($_POST['email']) ? $_POST['email'] : '';

        header('Content-Type: text/html; charset=UTF-8');

        $this->renderHeader();

        if ($email === '') {
            http_response_code(400);
            echo '<h1>Something is <span>missing</span></h1>';
            echo '<p class="subtitle">Please go back and enter your email address.</p>';
        } else {
            $db = Database::getInstance();
            $existing = $db->query("SELECT id FROM newsletter_subscribers WHERE email = '" . $email . "'");
            if (!$existing->fetchArray(SQLITE3_ASSOC)) {
                $db->exec("INSERT INTO newsletter_subscribers (name, email) VALUES ('" . $name . "', '" . $email . "')");
            }

            echo '<h1>Welcome to the <span>Wine Club</span></h1>';
            echo '<p class="subtitle">Thanks for subscribing, ' . $name . '!</p>';
            echo '<div class="card">We will send our monthly selection of Portuguese wines to <strong>' . $email . '</strong>.</div>';
        }

        $this->renderFooter();
        exit;
    }

    private function renderHeader() {
        echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Newsletter - TaintedPort</title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #0A0A0B; color: #FAFAFA; min-height: 100vh; }
    .container { max-width: 640px; margin: 0 auto; padding: 48px 24px; }
    h1 { font-size: 28px; font-weight: 700; margin-bottom: 8px; }
    h1 span { background: linear-gradient(135deg, #8B5CF6, #C084FC); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    .subtitle { color: #A1A1AA; font-size: 14px; margin-bottom: 32px; }
    .card { background: #18181B; border: 1px solid #27272A; border-radius: 12px; padding: 24px; margin-bottom: 24px; font-size: 15px; color: #E4E4E7; line-height: 1.6; }
    .btn { display: inline-flex; align-items: center; justify-content: center; padding: 10px 20px; border-radius: 8px; font-size: 14px; font-weight: 500; text-decoration: none; background: #18181B; border: 1px solid #27272A; color: #D4D4D8; }
    .btn:hover { border-color: #8B5CF680; color: white; }
    .notice { margin-top: 32px; padding: 12px 16px; background: #1a1a2e; border: 1px solid #8B5CF640; border-radius: 8px; font-size: 13px; color: #A1A1AA; }
  </style>
</head>
<body>
  <div class="container">
HTML;
    }

    private function renderFooter() {
        echo <<<HTML
    <a href="javascript:history.back()" class="btn">Go Back</a>
    <div class="notice">
      This is a demo application. No emails will actually be sent.
    </div>
  </div>
</body>
</html>
HTML;
    }
}
