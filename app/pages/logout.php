<?php
// Terminarea sesiunii. Doar prin POST cu CSRF — un link GET malitios
// nu poate delogá utilizatorul (logout CSRF).
if (is_post_action('logout')) {
    logout_user();
    session_boot();
    set_flash('success', 'Te-ai deconectat. La revedere!');
}
redirect('home');
