<?php
session_start();

echo "<h1>Session Debug</h1>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

if (isset($_SESSION['reporter_is_admin'])) {
    echo "<p>reporter_is_admin value: " . var_export($_SESSION['reporter_is_admin'], true) . "</p>";
    echo "<p>Type: " . gettype($_SESSION['reporter_is_admin']) . "</p>";
    echo "<p>Truthiness test: " . ($_SESSION['reporter_is_admin'] ? 'TRUE' : 'FALSE') . "</p>";
    echo "<p>Strict equality to 1: " . ($_SESSION['reporter_is_admin'] === 1 ? 'TRUE' : 'FALSE') . "</p>";
    echo "<p>Loose equality to 1: " . ($_SESSION['reporter_is_admin'] == 1 ? 'TRUE' : 'FALSE') . "</p>";
}
?>
