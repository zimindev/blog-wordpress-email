<?php

if (wp_get_environment_type() !== 'production') {
    add_filter('pre_wp_mail', '__return_true');      // nothing is sent
}
