# WordPress Emails Do Not Arrive: wp_mail and SMTP ✉️

![WordPress Emails Do Not Arrive: wp_mail and SMTP](cover.png)

> Fix WordPress email: why wp_mail fails, SMTP setup in code, SPF, DKIM, DMARC, HTML letters, attachments, logs and testing.

📖 Read on the blog: [blog.zimin.dev/wordpress-emails-not-sending-smtp-wp-mail-html](https://blog.zimin.dev/wordpress-emails-not-sending-smtp-wp-mail-html/)

▶️ Live demo: [zimindev.github.io/blog-wordpress-email](https://zimindev.github.io/blog-wordpress-email/)

Hi, friends! "I filled in the form, and nobody answered." The letter was sent, but it got to spam or was never sent at all. WordPress by itself just hands a letter to PHP, and mail services do not trust such letters. In the demo we make a neat letter, and a "postman" shows it instead of sending.

```php
<?php
// who the letters are from: an address on YOUR domain
add_filter('wp_mail_from', fn () => 'hello@pizza.example');
add_filter('wp_mail_from_name', fn () => 'Pizza Vince');

function pizza_letter(string $to, string $subject, string $text, array $button = []): bool
{
    $html = '<!doctype html><html><body style="margin:0;background:#fff3e0;font:16px/1.5 sans-serif">'
        . '<table role="presentation" width="100%"><tr><td align="center" style="padding:24px">'
        . '<table role="presentation" width="560" style="max-width:100%;background:#fff;border-radius:12px"><tr><td style="padding:28px">'
        . '<h1 style="margin:0 0 12px;font-size:22px;color:#b3261e">' . esc_html($subject) . '</h1>'
        . wpautop(esc_html($text))
        . ($button ? sprintf('<p><a href="%s" style="padding:12px 22px;color:#fff;background:#b3261e;border-radius:8px">%s</a></p>',
            esc_url($button[1]), esc_html($button[0])) : '')
        . '</td></tr></table></td></tr></table></body></html>';

    return wp_mail($to, $subject, $html, ['Content-Type: text/html; charset=UTF-8', 'Reply-To: kitchen@pizza.example']);
}

// a journal: what was sent and what was not
add_filter('wp_mail', function ($mail) {
    $log = get_option('mail_log', []);
    $log[] = ['to' => $mail['to'], 'subject' => $mail['subject']];
    update_option('mail_log', array_slice($log, -50), false);
    return $mail;
});
add_action('wp_mail_failed', fn (WP_Error $error) => print('⛔ ' . $error->get_error_message() . "\n"));

demo(function () {
    pizza_letter('marko@example.com', 'Your order is on its way', "Two Margheritas and a lemonade.\n\nThe courier will arrive in 30 minutes.",
        ['Follow the courier', home_url('/contacts/')]);

    // the standard letters can be changed too
    add_filter('retrieve_password_title', fn () => 'A new password for the pizzeria');
    echo "\n";
    retrieve_password('ivan');

    echo "\nThe journal:\n";
    foreach (get_option('mail_log') as $row) {
        echo '  ', implode(' — ', $row), "\n";
    }
});
```

## Why letters do not arrive

- The hosting forbids the function `mail()`. Or it works, but the address of the server has a bad reputation.
- The sender is `wordpress@example.com`, and such a mailbox does not exist.
- In a form the sender is the address of the visitor. For the mail service it is a forgery: your server sends on behalf of gmail.com. Put your address in `From` and the visitor's address in `Reply-To`.
- The domain has no SPF, DKIM and DMARC records.

## SMTP

Send through a real mailbox or a service (Brevo, Mailgun, Amazon SES, Postmark). Without a plugin it is ten lines:

```php
add_action('phpmailer_init', function ($mail) {
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->Port = 587;
    $mail->SMTPSecure = 'tls';
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASSWORD;
});
```

`wp-config.php`:

```php
define('SMTP_HOST', 'smtp.example.com');
define('SMTP_USER', 'hello@pizza.example');
define('SMTP_PASSWORD', '…');
```

Port 465 is `'ssl'`, port 587 is `'tls'`. An ordinary password from Gmail will not fit: you need an app password.

The plugins WP Mail SMTP and FluentSMTP do the same with a mouse. If letters are important (a shop), choose a service with a journal.

## Records of the domain

`DNS`:

```text
pizza.example.        TXT  "v=spf1 include:_spf.service.example ~all"
s1._domainkey…        TXT  "v=DKIM1; k=rsa; p=…"
_dmarc.pizza.example. TXT  "v=DMARC1; p=none; rua=mailto:dmarc@pizza.example"
```

- There is only **one** SPF record. Several senders are listed in it together.
- DKIM is given by the mail service.
- Start DMARC with `p=none`, read reports, then `quarantine`.

Send a letter to [mail-tester.com](https://www.mail-tester.com/): it will tell what is wrong.

## The letter itself

- Styles only inside tags, a layout with tables: mail programs live in the past.
- The width is up to 600 px, important text is not in a picture.
- Attachments: the fifth argument of `wp_mail()`, full paths to files. It is better to give a link.
- Do not do `add_filter('wp_mail_content_type', …)` for the whole site: plain letters from other plugins will lose their line breaks. Set a header for one letter, as in the demo.

## true does not mean "delivered"

`wp_mail()` returns `true` when the letter was **handed over**. What happened next is known only by the mail service. For errors listen to `wp_mail_failed`.

## Do not write to real people from a copy of the site

```php
if (wp_get_environment_type() !== 'production') {
    add_filter('pre_wp_mail', '__return_true');      // nothing is sent
}
```

Or use Mailpit: it catches all letters and shows them in a browser.

## Many letters

Do not send a newsletter to a thousand people in a loop: the page will hang, and the hosting will block you. Take a mailing service and always give a link for unsubscribing.

Read more: [wp_mail()](https://developer.wordpress.org/reference/functions/wp_mail/).

## Code examples

The demo is in `index.html`, `style.css` and `script.js`. It runs a real WordPress in the browser with [php-wasm](https://github.com/seanmorris/php-wasm) and [blog-wordpress-playground](https://github.com/zimindev/blog-wordpress-playground). All snippets from the article as separate files:

- [01-intro.php](examples/01-intro.php)
- [02-smtp.php](examples/02-smtp.php)
- [03-smtp.php](examples/03-smtp.php)
- [04-records-of-the-domain.txt](examples/04-records-of-the-domain.txt)
- [05-do-not-write-to-real-people-from-a-copy-of-th.php](examples/05-do-not-write-to-real-people-from-a-copy-of-th.php)

---

Author: [Sasha Zimin](https://zimin.dev) · Blog: [blog.zimin.dev](https://blog.zimin.dev)
