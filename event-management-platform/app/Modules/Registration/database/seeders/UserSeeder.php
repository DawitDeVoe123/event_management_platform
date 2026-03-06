<?php

namespace App\Modules\Registration\Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Registration\Models\User;
use App\Modules\Registration\Models\UserProfile;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create roles if they don't exist
        $this->createRoles();
        
        // Create permissions
        $this->createPermissions();
        
        // Create Super Admin
        $this->createSuperAdmin();
        
        // Create Admins
        $this->createAdmins();
        
        // Create Event Creators (approved and pending)
        $this->createEventCreators();
        
        // Create Regular Attendees
        $this->createAttendees();
    }

    /**
     * Create roles
     */
    private function createRoles(): void
    {
        $roles = [
            'super-admin' => 'Super Administrator',
            'admin' => 'Administrator',
            'event-creator' => 'Event Creator',
            'attendee' => 'Event Attendee'
        ];

        foreach ($roles as $name => $description) {
            Role::firstOrCreate(
                ['name' => $name],
                ['guard_name' => 'web']
            );
        }
    }

    /**
     * Create permissions
     */
    private function createPermissions(): void
    {
        $permissions = [
            // User management
            'view users',
            'create users',
            'edit users',
            'delete users',
            'manage user roles',
            
            // Creator approval
            'approve creators',
            'reject creators',
            
            // Event management
            'view events',
            'create events',
            'edit events',
            'delete events',
            'publish events',
            
            // Booking management
            'view bookings',
            'manage bookings',
            'process refunds',
            
            // Analytics
            'view analytics',
            'export reports',
            
            // System
            'access admin panel',
            'manage settings'
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission],
                ['guard_name' => 'web']
            );
        }

        // Assign all permissions to super-admin
        $superAdminRole = Role::where('name', 'super-admin')->first();
        $superAdminRole->givePermissionTo(Permission::all());

        // Assign specific permissions to admin
        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->givePermissionTo([
            'view users',
            'create users',
            'edit users',
            'approve creators',
            'reject creators',
            'view events',
            'create events',
            'edit events',
            'delete events',
            'publish events',
            'view bookings',
            'manage bookings',
            'process refunds',
            'view analytics',
            'export reports',
            'access admin panel'
        ]);

        // Assign permissions to event-creator
        $creatorRole = Role::where('name', 'event-creator')->first();
        $creatorRole->givePermissionTo([
            'view events',
            'create events',
            'edit events',
            'delete events',
            'view bookings',
            'manage bookings',
            'view analytics',
            'export reports'
        ]);

        // Assign permissions to attendee
        $attendeeRole = Role::where('name', 'attendee')->first();
        $attendeeRole->givePermissionTo([
            'view events'
        ]);
    }

    /**
     * Create Super Admin user
     */
    private function createSuperAdmin(): void
    {
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@events.com'],
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'username' => 'superadmin',
                'password' => Hash::make('Password123!'),
                'age' => 35,
                'user_type' => 'admin',
                'is_approved' => true,
                'approved_at' => now(),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $superAdmin->assignRole('super-admin');

        // Create profile
        UserProfile::firstOrCreate(
            ['user_id' => $superAdmin->id],
            [
                'phone' => '+1234567890',
                'address_line1' => '123 Admin St',
                'city' => 'Admin City',
                'state' => 'Admin State',
                'postal_code' => '12345',
                'country' => 'US',
                'bio' => 'Super Administrator of the platform'
            ]
        );
    }

    /**
     * Create Admin users
     */
    private function createAdmins(): void
    {
        $admins = [
            [
                'email' => 'admin1@events.com',
                'first_name' => 'John',
                'last_name' => 'Admin',
                'username' => 'johnadmin',
                'age' => 32,
                'phone' => '+1234567891',
                'bio' => 'Senior Platform Administrator'
            ],
            [
                'email' => 'admin2@events.com',
                'first_name' => 'Sarah',
                'last_name' => 'Admin',
                'username' => 'sarahadmin',
                'age' => 29,
                'phone' => '+1234567892',
                'bio' => 'Event Management Specialist'
            ],
            [
                'email' => 'admin3@events.com',
                'first_name' => 'Mike',
                'last_name' => 'Johnson',
                'username' => 'mikeadmin',
                'age' => 41,
                'phone' => '+1234567893',
                'bio' => 'Technical Administrator'
            ]
        ];

        foreach ($admins as $adminData) {
            $admin = User::firstOrCreate(
                ['email' => $adminData['email']],
                [
                    'first_name' => $adminData['first_name'],
                    'last_name' => $adminData['last_name'],
                    'username' => $adminData['username'],
                    'password' => Hash::make('Password123!'),
                    'age' => $adminData['age'],
                    'user_type' => 'admin',
                    'is_approved' => true,
                    'approved_at' => now(),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $admin->assignRole('admin');

            UserProfile::firstOrCreate(
                ['user_id' => $admin->id],
                [
                    'phone' => $adminData['phone'],
                    'address_line1' => '456 Admin Ave',
                    'city' => 'Admin Town',
                    'state' => 'Admin State',
                    'postal_code' => '67890',
                    'country' => 'US',
                    'bio' => $adminData['bio']
                ]
            );
        }
    }

    /**
     * Create Event Creators (both approved and pending)
     */
    private function createEventCreators(): void
    {
        // Approved Event Creators
        $approvedCreators = [
            [
                'email' => 'creator1@events.com',
                'first_name' => 'Alice',
                'last_name' => 'Wonder',
                'username' => 'aliceevents',
                'age' => 28,
                'organization' => 'Alice Event Planning',
                'phone' => '+1234567894',
                'tax_id' => 'TAX123456',
                'bio' => 'Professional event planner specializing in corporate events'
            ],
            [
                'email' => 'creator2@events.com',
                'first_name' => 'Bob',
                'last_name' => 'Builder',
                'username' => 'bobevents',
                'age' => 35,
                'organization' => 'Bob\'s Concert Productions',
                'phone' => '+1234567895',
                'tax_id' => 'TAX789012',
                'bio' => 'Concert and music festival organizer'
            ],
            [
                'email' => 'creator3@events.com',
                'first_name' => 'Carol',
                'last_name' => 'Chen',
                'username' => 'carolevents',
                'age' => 42,
                'organization' => 'Carol Cultural Events',
                'phone' => '+1234567896',
                'tax_id' => 'TAX345678',
                'bio' => 'Cultural festival and art exhibition organizer'
            ]
        ];

        foreach ($approvedCreators as $creatorData) {
            $creator = User::firstOrCreate(
                ['email' => $creatorData['email']],
                [
                    'first_name' => $creatorData['first_name'],
                    'last_name' => $creatorData['last_name'],
                    'username' => $creatorData['username'],
                    'password' => Hash::make('Password123!'),
                    'age' => $creatorData['age'],
                    'user_type' => 'event_creator',
                    'organization_name' => $creatorData['organization'],
                    'phone' => $creatorData['phone'],
                    'tax_id' => $creatorData['tax_id'],
                    'is_approved' => true,
                    'approved_at' => now()->subDays(rand(1, 30)),
                    'approved_by' => 1, // Super Admin
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $creator->assignRole('event-creator');

            UserProfile::firstOrCreate(
                ['user_id' => $creator->id],
                [
                    'phone' => $creatorData['phone'],
                    'address_line1' => '789 Creator Blvd',
                    'city' => 'Event City',
                    'state' => 'Event State',
                    'postal_code' => '54321',
                    'country' => 'US',
                    'bio' => $creatorData['bio']
                ]
            );
        }

        // Pending Event Creators (waiting for approval)
        $pendingCreators = [
            [
                'email' => 'pending1@events.com',
                'first_name' => 'David',
                'last_name' => 'Miller',
                'username' => 'davidpending',
                'age' => 31,
                'organization' => 'David\'s Wedding Planning',
                'phone' => '+1234567897',
                'tax_id' => 'TAX901234',
                'bio' => 'Wedding and special events planner'
            ],
            [
                'email' => 'pending2@events.com',
                'first_name' => 'Emma',
                'last_name' => 'Wilson',
                'username' => 'emmapending',
                'age' => 27,
                'organization' => 'Emma Tech Events',
                'phone' => '+1234567898',
                'tax_id' => 'TAX567890',
                'bio' => 'Tech conference and meetup organizer'
            ],
            [
                'email' => 'pending3@events.com',
                'first_name' => 'Frank',
                'last_name' => 'Thomas',
                'username' => 'frankpending',
                'age' => 45,
                'organization' => 'Frank Sports Events',
                'phone' => '+1234567899',
                'tax_id' => 'TAX123890',
                'bio' => 'Sports tournament and competition organizer'
            ]
        ];

        foreach ($pendingCreators as $creatorData) {
            $creator = User::firstOrCreate(
                ['email' => $creatorData['email']],
                [
                    'first_name' => $creatorData['first_name'],
                    'last_name' => $creatorData['last_name'],
                    'username' => $creatorData['username'],
                    'password' => Hash::make('Password123!'),
                    'age' => $creatorData['age'],
                    'user_type' => 'event_creator',
                    'organization_name' => $creatorData['organization'],
                    'phone' => $creatorData['phone'],
                    'tax_id' => $creatorData['tax_id'],
                    'is_approved' => false,
                    'approved_at' => null,
                    'approved_by' => null,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            // Don't assign role yet - pending approval
            // Role will be assigned upon approval

            UserProfile::firstOrCreate(
                ['user_id' => $creator->id],
                [
                    'phone' => $creatorData['phone'],
                    'address_line1' => '321 Pending Lane',
                    'city' => 'Approval City',
                    'state' => 'Pending State',
                    'postal_code' => '13579',
                    'country' => 'US',
                    'bio' => $creatorData['bio']
                ]
            );
        }
    }

    /**
     * Create Regular Attendees
     */
    private function createAttendees(): void
    {
        $attendees = [
            [
                'email' => 'attendee1@events.com',
                'first_name' => 'Grace',
                'last_name' => 'Hopper',
                'username' => 'gracehopper',
                'age' => 25,
                'phone' => '+1234567810',
                'bio' => 'Tech enthusiast and conference attendee'
            ],
            [
                'email' => 'attendee2@events.com',
                'first_name' => 'Henry',
                'last_name' => 'Ford',
                'username' => 'henryford',
                'age' => 33,
                'phone' => '+1234567811',
                'bio' => 'Music festival lover'
            ],
            [
                'email' => 'attendee3@events.com',
                'first_name' => 'Ivy',
                'last_name' => 'Chen',
                'username' => 'ivychen',
                'age' => 29,
                'phone' => '+1234567812',
                'bio' => 'Art exhibition enthusiast'
            ],
            [
                'email' => 'attendee4@events.com',
                'first_name' => 'Jack',
                'last_name' => 'London',
                'username' => 'jacklondon',
                'age' => 41,
                'phone' => '+1234567813',
                'bio' => 'Sports event attendee'
            ],
            [
                'email' => 'attendee5@events.com',
                'first_name' => 'Kelly',
                'last_name' => 'Clark',
                'username' => 'kellyclark',
                'age' => 22,
                'phone' => '+1234567814',
                'bio' => 'Student and workshop participant'
            ],
            [
                'email' => 'attendee6@events.com',
                'first_name' => 'Larry',
                'last_name' => 'Page',
                'username' => 'larrypage',
                'age' => 37,
                'phone' => '+1234567815',
                'bio' => 'Business conference attendee'
            ],
            [
                'email' => 'attendee7@events.com',
                'first_name' => 'Mona',
                'last_name' => 'Lisa',
                'username' => 'monalisa',
                'age' => 48,
                'phone' => '+1234567816',
                'bio' => 'Art and culture events'
            ],
            [
                'email' => 'attendee8@events.com',
                'first_name' => 'Neil',
                'last_name' => 'Armstrong',
                'username' => 'neilarmstrong',
                'age' => 52,
                'phone' => '+1234567817',
                'bio' => 'Science and space events'
            ],
            [
                'email' => 'attendee9@events.com',
                'first_name' => 'Olivia',
                'last_name' => 'Rodrigo',
                'username' => 'oliviarodrigo',
                'age' => 19,
                'phone' => '+1234567818',
                'bio' => 'Concert and music events'
            ],
            [
                'email' => 'attendee10@events.com',
                'first_name' => 'Peter',
                'last_name' => 'Pan',
                'username' => 'peterpan',
                'age' => 24,
                'phone' => '+1234567819',
                'bio' => 'Theater and performance arts'
            ]
        ];

        foreach ($attendees as $index => $attendeeData) {
            $attendee = User::firstOrCreate(
                ['email' => $attendeeData['email']],
                [
                    'first_name' => $attendeeData['first_name'],
                    'last_name' => $attendeeData['last_name'],
                    'username' => $attendeeData['username'],
                    'password' => Hash::make('Password123!'),
                    'age' => $attendeeData['age'],
                    'user_type' => 'attendee',
                    'is_approved' => true,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $attendee->assignRole('attendee');

            UserProfile::firstOrCreate(
                ['user_id' => $attendee->id],
                [
                    'phone' => $attendeeData['phone'],
                    'address_line1' => rand(1, 999) . ' Attendee Street',
                    'city' => ['New York', 'Los Angeles', 'Chicago', 'Houston', 'Phoenix'][array_rand(['New York', 'Los Angeles', 'Chicago', 'Houston', 'Phoenix'])],
                    'state' => ['NY', 'CA', 'IL', 'TX', 'AZ'][array_rand(['NY', 'CA', 'IL', 'TX', 'AZ'])],
                    'postal_code' => rand(10000, 99999),
                    'country' => 'US',
                    'bio' => $attendeeData['bio']
                ]
            );
        }
    }

    /**
     * Get all users for testing
     */
    public static function getTestUsers(): array
    {
        return [
            'super_admin' => [
                'email' => 'superadmin@events.com',
                'password' => 'Password123!',
                'role' => 'super-admin'
            ],
            'admin' => [
                'email' => 'admin1@events.com',
                'password' => 'Password123!',
                'role' => 'admin'
            ],
            'approved_creator' => [
                'email' => 'creator1@events.com',
                'password' => 'Password123!',
                'role' => 'event-creator'
            ],
            'pending_creator' => [
                'email' => 'pending1@events.com',
                'password' => 'Password123!',
                'role' => 'pending'
            ],
            'attendee' => [
                'email' => 'attendee1@events.com',
                'password' => 'Password123!',
                'role' => 'attendee'
            ]
        ];
    }
}