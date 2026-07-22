$ErrorActionPreference = 'Stop';

# Set working directory
set-location C:\Users\craig\DHRS

# Create a simple cleanup script
$script = @"
<?php
require 'vendor/autoload.php';

\$app = require_once 'bootstrap/app.php';
\$kernel = \$app->make(Illuminate\\Contracts\\Http\\Kernel::class);
\$kernel->bootstrap();

use App\\Models\\User;

\$email = 'camilla.kuhlman@example.com';
\$user = User::where('email', \$email)->with('patient', 'children', 'maternalRecords', 'appointments')->first();

if (\$user) {
    echo "Found stray user: {0}" -f \$user->name;
    echo " ({0})" -f \$user->email;
    echo "User ID: {0}" -f \$user->id;
    
    # Check for associated patient data
    if (\$user->patient) {
        echo "\nCRITICAL WARNING:";
        echo "  User has an associated patient record (ID: {0})" -f \$user->patient->id;
        echo "  Deleting this user would cause FOREIGN KEY CONSTRAINT VIOLATIONS.";
        echo "  Recommending manual cleanup or account restoration.";
        echo "\nSKIPPING DELETION to prevent database corruption.";
    } else {
        echo "\nNo associated patient data - proceeding with deletion.\n";
        \$user->delete();
        echo "User deleted successfully.\n";
    }
} else {
    echo "Stray user not found.\n";
}
"@;

# Write and execute the script
$script | Out-File -FilePath 'cleanup.php';
php cleanup.php;

# Remove temporary file
rm cleanup.php -Force;