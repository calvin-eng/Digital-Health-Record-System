<?php
require __DIR__ . '/vendor/autoload.php';

// Initialize Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use App\Models\User;

// Find the stray user
$email = 'camilla.kuhlman@example.com';
$user = User::where('email', $email)->with('patient', 'children', 'maternalRecords', 'appointments')->first();

if ($user) {
    echo "Found stray user: {$user->name} ({$user->email})\n";
    echo "User ID: {$user->id}\n";
    echo "Phone: {$user->phone}\n";
    echo "Is active: " . ($user->is_active ? 'Yes' : 'No') . "\n";
    
    if ($user->patient) {
        echo "Has patient record (ID: {$user->patient->id})\n";
        echo "Patient name: {$user->patient->name}\n";
        echo "Children: {$user->patient->children->count()}\n";
        echo "Maternal records: {$user->patient->maternalRecords->count()}\n";
        echo "Appointments: {$user->patient->appointments->count()}\n";
        echo "NOTE: This user has ASSOCIATED records. Deleting may cause foreign key constraint issues.\n";
        echo "Consider checking and cleaning up related records first.\n";
    } else {
        echo "No patient record (clean)\n";
        echo "Proceeding with deletion...\n";
        $user->delete();
        echo "User deleted successfully.\n";
    }
} else {
    echo "Stray user not found.\n";
}
"