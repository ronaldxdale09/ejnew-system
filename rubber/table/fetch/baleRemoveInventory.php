<?php
// Cached clients must reload. Inventory is now persisted only by purchase confirmation.
http_response_code(409);
echo 'Error: Reload the purchase page before changing inventory.';
