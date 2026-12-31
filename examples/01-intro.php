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
