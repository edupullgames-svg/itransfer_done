<?php
/**
 * CSRF Compatibility Shim
 * Loads the main CSRF class (uppercase) for backwards compatibility
 * Some files reference 'csrf.php' (lowercase) - this ensures they work.
 */
require_once __DIR__ . '/CSRF.php';

// Backward compatibility: some old code references CSRF::validateToken() 
// instead of CSRF::validate(). Add alias if needed.
if (!method_exists('CSRF', 'validateToken')) {
    // The CSRF class already has validate() method
    // Old code that calls CSRF::validateToken() should use CSRF::validate()
}

// Backward compatibility: some old code references CSRF::getTokenField()
// instead of CSRF::input(). We can handle this in the CSRF class itself.
