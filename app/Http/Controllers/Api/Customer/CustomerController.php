<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Customer;
use App\Models\GalleryItem;
use App\Models\CommitteePerson;
use App\Models\Banner;
use App\Models\Notice;
use App\Models\Village;
use App\Models\Event;
use App\Models\News;
use App\Models\Support;
use App\Models\CustomerPlan;
use App\Models\FamilyMember;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\EventRSVP;
use App\Models\Helpline;
use App\Models\Link;
use App\Models\SupportCategory;
use App\Models\QrCode;
use App\Models\EventProgramme;
use App\Models\EventProgrammeRegistration;
use App\Models\GreetingTemplate;
use App\Models\Notification;
use App\Services\EventProgrammeRegistrationService;
use App\Services\RealTimeNotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class CustomerController extends Controller
{
    private function familyViewerForbidden(string $action = 'perform this action')
    {
        return response()->json([
            'status' => 'error',
            'message' => "Family Viewer accounts have view-only access and cannot {$action}.",
        ], 403);
    }

    /**
     * Display the customer profile
     */
    public function profile(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Load customer with village relationship if customer has a village_id
        if ($customer->village_id) {
            $customer = Customer::with([
                'village' => function ($query) {
                    $query->select('id', 'name');
                }
            ])->find($customer->id);

            // Add village_name attribute to the customer object for frontend use
            $customer->village_name = $customer->village ? $customer->village->name : null;
        }

        // Convert to array to safely modify the response data
        $responseData = $customer->toArray();
        $responseData['role'] = $customer->isFamilyViewer() ? 'family_viewer' : 'primary';
        $responseData['is_family_viewer'] = $customer->isFamilyViewer();
        $responseData['permissions'] = $customer->getPermissionsArray();

        if ($customer->isFamilyViewer()) {
            $parent = $customer->parentCustomer()->select('id', 'name', 'mobile', 'admin_customer_id')->first();
            $responseData['parent_customer'] = $parent;
            $responseData['membership_id'] = $parent?->admin_customer_id;
        } else {
            $responseData['membership_id'] = $customer->admin_customer_id;
        }

        // FIX 1 & 2: Separate into independent IF statements so BOTH execute
        if ($customer->image) {
            $responseData['image'] = (strpos($customer->image, 'uploads/') === 0)
                ? url($customer->image)
                : url('storage/' . $customer->image);
        } else {
            $responseData['image'] = null;
        }

        if ($customer->background_image) {
            $responseData['background_image'] = (strpos($customer->background_image, 'uploads/') === 0)
                ? url($customer->background_image)
                : url('storage/' . $customer->background_image); // Fixed comma typo to string concatenation
        } else {
            $responseData['background_image'] = null;
        }

        return response()->json([
            'status' => 'success',
            'data' => $responseData
        ]);
    }

    /**
     * Update the customer profile
     */
    public function updateProfile(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        if ($customer && $customer->isFamilyViewer()) {
            return $this->familyViewerForbidden('modify profile details');
        }

        $validatedData = $request->validate([
            'name' => 'required|string|max:100',
            'father_name' => 'nullable|string|max:100',
            'gotra' => 'nullable|string|max:100',
            'label_name' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'ms_firm_name' => 'nullable|string|max:100',
            'dno' => 'nullable|string|max:50',
            'street_road' => 'nullable|string|max:150',
            'address2' => 'nullable|string|max:150',
            'city' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:10',
            'whatsapp' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'age' => 'nullable|integer|min:0|max:150',
            'gender' => 'nullable|in:male,female,other',
            'business_type' => 'nullable|string|max:100',
            'business_name' => 'nullable|string|max:100',
            'product_service' => 'nullable|string|max:100',
            'office_address' => 'nullable|string|max:500',
            'date_of_birth' => 'nullable|date',
            'anniversary_date' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'background_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:4096',
        ]);

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '.' . $image->extension();
            $image->move(public_path('uploads/customers'), $imageName);
            $validatedData['image'] = 'uploads/customers/' . $imageName;
        }

        if ($request->hasFile('background_image')) {
            $background_image = $request->file('background_image');
            $imageName = time() . '.' . $background_image->extension();
            // FIX 3: Fixed folder path string structure to include missing slashes
            $background_image->move(public_path('uploads/customer_backgrounds'), $imageName);
            $validatedData['background_image'] = 'uploads/customer_backgrounds/' . $imageName;
        }

        $customer->update($validatedData);

        // Reload customer with village relationship if customer has a village_id
        if ($customer->village_id) {
            $customer = Customer::with([
                'village' => function ($query) {
                    $query->select('id', 'name');
                }
            ])->find($customer->id);

            // Add village_name attribute to the customer object for frontend use
            $customer->village_name = $customer->village ? $customer->village->name : null;
        }

        $responseData = $customer->toArray();

        // Standardize URL output for the immediate update response block
        if (!empty($customer->image)) {
            $responseData['image'] = (strpos($customer->image, 'uploads/') === 0) ? url($customer->image) : url('storage/' . $customer->image);
        }

        if (!empty($customer->background_image)) {
            $responseData['background_image'] = (strpos($customer->background_image, 'uploads/') === 0) ? url($customer->background_image) : url('storage/' . $customer->background_image);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Profile updated successfully!',
            'data' => $responseData
        ]);
    }

    /**
     * Display customer notifications
     */
    public function notifications(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get notifications for the customer, ordered by newest first
        $notifications = $customer->notifications()->latest()->get();

        return response()->json([
            'status' => 'success',
            'data' => $notifications
        ]);
    }

    /**
     * Get all types of notifications including admin updates
     */
    public function getAllNotifications(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Validate that the customer has an admin
        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        $notifications = [];

        // Get database notifications
        $databaseNotifications = \App\Models\Notification::where('customer_id', $customer->id)
            ->where('is_read', false)
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($databaseNotifications as $dbNotification) {
            $notificationItem = [
                'id' => $dbNotification->id,
                'type' => $dbNotification->type,
                'title' => $this->getNotificationTitle($dbNotification->type),
                'message' => $dbNotification->message,
                'is_read' => $dbNotification->is_read,
                'read_at' => $dbNotification->read_at,
                'created_at' => $dbNotification->created_at,
                'data' => null
            ];

            // Add related data based on notification type
            if ($dbNotification->related_type && $dbNotification->related_id) {
                switch ($dbNotification->related_type) {
                    case 'event':
                        $event = \App\Models\Event::find($dbNotification->related_id);
                        if ($event) {
                            $notificationItem['data'] = $event;
                        }
                        break;
                    case 'gallery':
                    case 'gallery_item':
                        $gallery = \App\Models\GalleryItem::find($dbNotification->related_id);
                        if ($gallery) {
                            $notificationItem['data'] = $gallery;
                        }
                        break;
                    case 'news':
                        $news = \App\Models\News::find($dbNotification->related_id);
                        if ($news) {
                            $notificationItem['data'] = $news;
                        }
                        break;
                    case 'banner':
                        $banner = \App\Models\Banner::find($dbNotification->related_id);
                        if ($banner) {
                            $notificationItem['data'] = $banner;
                        }
                        break;
                    case 'event_programme':
                        $eventProgramme = EventProgramme::find($dbNotification->related_id);
                        if ($eventProgramme) {
                            $notificationItem['data'] = $eventProgramme;
                        }
                        break;
                    case 'customer':
                        $customerData = \App\Models\Customer::find($dbNotification->related_id);
                        if ($customerData) {
                            $notificationItem['data'] = $customerData;
                        }
                        break;
                }
            }

            $notifications[] = $notificationItem;
        }

        // // Get admin events
        // $events = \App\Models\Event::where('admin_id', $customer->admin_id)
        //     ->where('status', 'active')
        //     ->where('created_at', '>=', now()->subDays(7)) // Last 7 days
        //     ->orderBy('created_at', 'desc')
        //     ->get();

        // foreach ($events as $event) {
        //     $notifications[] = [
        //         'type' => 'event',
        //         'title' => 'New Event Added',
        //         'message' => $event->name,
        //         'data' => $event,
        //         'created_at' => $event->created_at
        //     ];
        // }

        // // Get admin gallery items
        // $galleries = \App\Models\GalleryItem::where('admin_id', $customer->admin_id)
        //     ->where('status', 'active')
        //     ->where('created_at', '>=', now()->subDays(7)) // Last 7 days
        //     ->orderBy('created_at', 'desc')
        //     ->get();

        // foreach ($galleries as $gallery) {
        //     $notifications[] = [
        //         'type' => 'gallery',
        //         'title' => 'New Gallery Added',
        //         'message' => $gallery->title,
        //         'data' => $gallery,
        //         'created_at' => $gallery->created_at
        //     ];
        // }

        // // Get admin news
        // $news = \App\Models\News::where('admin_id', $customer->admin_id)
        //     ->where('status', 'active')
        //     ->where('created_at', '>=', now()->subDays(7)) // Last 7 days
        //     ->orderBy('created_at', 'desc')
        //     ->get();

        // foreach ($news as $new) {
        //     $notifications[] = [
        //         'type' => 'news',
        //         'title' => 'New News Added',
        //         'message' => $new->title,
        //         'data' => $new,
        //         'created_at' => $new->created_at
        //     ];
        // }

        // // Get today's birthdays
        // $birthdays = \App\Models\Customer::where('admin_id', $customer->admin_id)
        //     ->whereNotNull('date_of_birth')
        //     ->whereRaw('MONTH(date_of_birth) = ?', [date('m')])
        //     ->whereRaw('DAY(date_of_birth) = ?', [date('d')])
        //     ->select('id', 'name', 'mobile', 'date_of_birth')
        //     ->get();

        // foreach ($birthdays as $birthday) {
        //     $notifications[] = [
        //         'type' => 'birthday',
        //         'title' => 'Today is Birthday',
        //         'message' => $birthday->name . ' has a birthday today!',
        //         'data' => $birthday,
        //         'created_at' => now()
        //     ];
        // }

        // Get today's anniversaries
        $anniversaries = \App\Models\Customer::where('admin_id', $customer->admin_id)
            ->whereNotNull('anniversary_date')
            ->whereRaw('MONTH(anniversary_date) = ?', [date('m')])
            ->whereRaw('DAY(anniversary_date) = ?', [date('d')])
            ->select('id', 'name', 'mobile', 'anniversary_date')
            ->get();

        foreach ($anniversaries as $anniversary) {
            $notifications[] = [
                'type' => 'anniversary',
                'title' => 'Today is Anniversary',
                'message' => $anniversary->name . ' has an anniversary today!',
                'data' => $anniversary,
                'created_at' => now()
            ];
        }

        // Sort all notifications by date (newest first)
        usort($notifications, function ($a, $b) {
            $dateA = $a['created_at'] instanceof \Carbon\Carbon ? $a['created_at'] : strtotime($a['created_at']);
            $dateB = $b['created_at'] instanceof \Carbon\Carbon ? $b['created_at'] : strtotime($b['created_at']);

            if (is_numeric($dateA) && is_numeric($dateB)) {
                return $dateB - $dateA; // Descending order (newest first)
            }

            // If one is Carbon and other is string, convert both to timestamp
            $timestampA = is_object($dateA) ? $dateA->timestamp : $dateA;
            $timestampB = is_object($dateB) ? $dateB->timestamp : $dateB;

            return $timestampB - $timestampA;
        });

        return response()->json([
            'status' => 'success',
            'data' => $notifications
        ]);
    }

    /**
     * Helper method to get notification title based on type
     */
    private function getNotificationTitle($type)
    {
        $titles = [
            'event_added' => 'New Event Added',
            'news_added' => 'New News Added',
            'gallery_added' => 'New Gallery Added',
            'banner_added' => 'New Banner Added',
            'birthday_today' => 'Today is Birthday',
            'anniversary_today' => 'Today is Anniversary',
            'birthday_wish' => 'Birthday Wish',
            'anniversary_wish' => 'Anniversary Wish',
            'custom_wish' => 'Greeting Wish',
        ];

        return $titles[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    /**
     * Display customer plans
     */
    public function plans(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();
        $plans = CustomerPlan::with('customer')
            ->where('customer_id', $customer->effectiveCustomerId())
            ->get();

        return response()->json([
            'status' => 'success',
            'is_read_only' => $customer->isFamilyViewer(),
            'data' => $plans
        ]);
    }

    public function listCustomers(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // 1. Validate the logged-in customer/user
        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        $search = $request->query('search');

        // ==========================================
        // STEP A: FETCH AND FORMAT COMMITTEE MEMBERS
        // ==========================================
        $committeeQuery = CommitteePerson::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->orderBy('sort_order', 'asc');

        // Apply search filter to committee members if a search term exists
        if ($search) {
            $committeeQuery->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%')
                    ->orWhere('designation', 'LIKE', '%' . $search . '%'); // Adjust fields as per your CommitteePerson table
            });
        }

        $committeeMembers = $committeeQuery->get();

        $formattedCommittee = $committeeMembers->map(function ($member) {
            $memberArray = $member->toArray();

            // Flag them clearly so the frontend knows they are committee members
            $memberArray['is_committee'] = true;

            // Guarantee Full Image URLs for Committee Member
            if (!empty($member->image_path)) {
                $memberArray['image'] = (strpos($member->image_path, 'uploads/') === 0)
                    ? url($member->image_path)
                    : url('storage/' . $member->image_path);
            } else {
                $memberArray['image'] = null;
            }
            $memberArray['image_path'] = $memberArray['image']; // Maintain both keys for compatibility

            return $memberArray;
        })->toArray();


        // ==========================================
        // STEP B: FETCH AND FORMAT REGULAR CUSTOMERS (primary members only)
        // ==========================================
        $query = Customer::primaryMembers()->with(['village', 'familyMembers'])
            ->where('admin_id', $customer->admin_id)
            ->orderBy('name', 'asc');

        // Apply search filter to customers
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%')
                    ->orWhere('mobile', 'LIKE', '%' . $search . '%')
                    ->orWhere('whatsapp', 'LIKE', '%' . $search . '%')
                    ->orWhere('email', 'LIKE', '%' . $search . '%')
                    ->orWhere('business_name', 'LIKE', '%' . $search . '%')
                    ->orWhere('business_type', 'LIKE', '%' . $search . '%')
                    ->orWhere('gotra', 'LIKE', '%' . $search . '%')
                    ->orWhere('father_name', 'LIKE', '%' . $search . '%');
            });
        }

        $customers = $query->get();

        // Track unseen customers logic (primary members only)
        $unseenCustomerIds = Customer::primaryMembers()->where('admin_id', $customer->admin_id)
            ->whereDoesntHave('viewers', function ($q) use ($customer) {
                $q->where('user_id', $customer->id);
            })
            ->pluck('id')
            ->toArray();

        $newCustomersCount = count($unseenCustomerIds);

        if ($newCustomersCount > 0) {
            $insertData = [];
            foreach ($unseenCustomerIds as $id) {
                $insertData[] = [
                    'user_id' => $customer->id,
                    'customer_id' => $id,
                    'created_at' => \Carbon\Carbon::now(),
                    'updated_at' => \Carbon\Carbon::now(),
                ];
            }
            \DB::table('customer_views')->insertOrIgnore($insertData);
        }

        $formattedCustomers = $customers->toArray();

        foreach ($formattedCustomers as &$item) {
            $item['is_committee'] = false; // Flag regular customers

            // Format Dates
            if (!empty($item['date_of_birth'])) {
                $item['date_of_birth'] = \Carbon\Carbon::parse($item['date_of_birth'])->toIso8601String();
            }
            if (!empty($item['anniversary_date'])) {
                $item['anniversary_date'] = \Carbon\Carbon::parse($item['anniversary_date'])->toIso8601String();
            }

            // Guarantee Full Image URLs for Customer
            if (!empty($item['image'])) {
                $item['image'] = (strpos($item['image'], 'http') === 0) ? $item['image'] : (
                    (strpos($item['image'], 'uploads/') === 0) ? url($item['image']) : url('storage/' . $item['image'])
                );
            } else {
                $item['image'] = null;
            }

            if (!empty($item['background_image'])) {
                $item['background_image'] = (strpos($item['background_image'], 'http') === 0) ? $item['background_image'] : (
                    (strpos($item['background_image'], 'uploads/') === 0) ? url($item['background_image']) : url('storage/' . $item['background_image'])
                );
            } else {
                $item['background_image'] = null;
            }

            // Guarantee Full Image URLs for Family Members
            if (!empty($item['family_members']) && is_array($item['family_members'])) {
                foreach ($item['family_members'] as &$member) {
                    if (!empty($member['image'])) {
                        $member['image'] = (strpos($member['image'], 'http') === 0) ? $member['image'] : (
                            (strpos($member['image'], 'uploads/') === 0) ? url($member['image']) : url('storage/' . $member['image'])
                        );
                    } else {
                        $member['image'] = null;
                    }
                }
            }
        }

        // ==========================================
        // STEP C: COMBINE BOTH LISTS
        // ==========================================
        $combinedData = array_merge($formattedCommittee, $formattedCustomers);

        // Return combined response
        return response()->json([
            'status' => 'success',
            'total_count' => count($combinedData),
            'committee_count' => count($formattedCommittee),
            'customer_count' => count($formattedCustomers),
            'new_items_count' => $newCustomersCount,
            'data' => $combinedData
        ]);
    }

    public function showCustomer(Request $request, $id)
    {
        $customer = Auth::guard('sanctum')->user();

        // Validate that the customer has an admin
        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        // Get the specific primary customer from the same admin (with village and family members)
        $targetCustomer = Customer::primaryMembers()->with(['village', 'familyMembers'])
            ->where('id', $id)
            ->where('admin_id', $customer->admin_id)
            ->first();

        // Check if customer exists and belongs to the same admin
        if (!$targetCustomer) {
            return response()->json([
                'status' => 'error',
                'message' => 'Customer not found or access denied.'
            ], 404);
        }

        // Convert to array to explicitly sanitize/guarantee asset prefix paths
        $targetArray = $targetCustomer->toArray();

        // GUARANTEE FULL IMAGE URLS FOR SHOW INDIVIDUAL VIEW
        if (!empty($targetArray['image'])) {
            $targetArray['image'] = (strpos($targetArray['image'], 'http') === 0) ? $targetArray['image'] : (
                (strpos($targetArray['image'], 'uploads/') === 0) ? url($targetArray['image']) : url('storage/' . $targetArray['image'])
            );
        } else {
            $targetArray['image'] = null;
        }

        if (!empty($targetArray['background_image'])) {
            $targetArray['background_image'] = (strpos($targetArray['background_image'], 'http') === 0) ? $targetArray['background_image'] : (
                (strpos($targetArray['background_image'], 'uploads/') === 0) ? url($targetArray['background_image']) : url('storage/' . $targetArray['background_image'])
            );
        } else {
            $targetArray['background_image'] = null;
        }

        // GUARANTEE FULL IMAGE URLS FOR FAMILY MEMBERS
        if (!empty($targetArray['family_members']) && is_array($targetArray['family_members'])) {
            foreach ($targetArray['family_members'] as &$member) {
                if (!empty($member['image'])) {
                    $member['image'] = (strpos($member['image'], 'http') === 0) ? $member['image'] : (
                        (strpos($member['image'], 'uploads/') === 0) ? url($member['image']) : url('storage/' . $member['image'])
                    );
                } else {
                    $member['image'] = null;
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'data' => $targetArray
        ]);
    }

    public function getSocialLinks(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // 1. Validate the logged-in customer session
        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        // 2. Fetch the links matching the customer's admin_id
        $links = Link::where('admin_id', $customer->admin_id)->first();

        // 3. If no links are configured yet, return fallback empty values
        if (!$links) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'whatsapp_link' => null,
                    'facebook_link' => null,
                    'email_link' => null,
                    'twitter_link' => null,
                    'instagram_link' => null,
                    'linkedin_link' => null,
                    'youtube_link' => null,
                ]
            ]);
        }

        // 4. Return the configured links matching your API standard structure
        return response()->json([
            'status' => 'success',
            'data' => [
                // 'id'             => $links->id,
                // 'admin_id'       => $links->admin_id,
                'whatsapp_link' => $links->whatsapp_link,
                'facebook_link' => $links->facebook_link,
                'email_link' => $links->email_link,
                'twitter_link' => $links->twitter_link,
                'instagram_link' => $links->instagram_link,
                'linkedin_link' => $links->linkedin_link,
                'youtube_link' => $links->youtube_link,
            ]
        ]);
    }

    // Customer Mark As Read 
    public function markAsSeen($id)
    {
        $user = Auth::guard('sanctum')->user();

        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated.'], 401);
        }

        $customerProfile = Customer::find($id);

        if (!$customerProfile) {
            return response()->json(['status' => 'error', 'message' => 'Customer not found.'], 404);
        }

        // Attach the user ID to the customer's viewers list if it isn't already there
        // syncWithoutDetaching prevents duplicate database row errors
        $customerProfile->viewers()->syncWithoutDetaching([$user->id]);

        return response()->json([
            'status' => 'success',
            'message' => 'Customer marked as viewed.'
        ]);
    }

    /**
     * Display gallery items from the customer's admin
     */
    public function gallery(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get gallery items
        $galleryItems = GalleryItem::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->orderBy('created_at', 'desc')
            ->get();

        // Format image/video URLs
        $galleryItemsWithUrls = $galleryItems->map(function ($item) {

            $itemArray = $item->toArray();

            // Full image URLs
            $itemArray['image_urls'] = collect($item->image_paths)->map(function ($path) {

                return filter_var($path, FILTER_VALIDATE_URL)
                    ? $path
                    : asset('storage/' . $path);
            })->toArray();

            // Full video URLs
            $itemArray['video_urls'] = collect($item->video_paths)->map(function ($path) {

                return filter_var($path, FILTER_VALIDATE_URL)
                    ? $path
                    : asset('storage/' . $path);
            })->toArray();

            // Remove old fields
            unset($itemArray['image_paths']);
            unset($itemArray['video_paths']);
            unset($itemArray['image_paths_url']);
            unset($itemArray['video_paths_url']);

            return $itemArray;
        });

        return response()->json([
            'status' => 'success',
            'data' => $galleryItemsWithUrls
        ]);
    }

    /**
     * Display banner items from the customer's admin
     */
    public function banner(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get banner items from the same admin
        $banners = Banner::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->orderBy('created_at', 'desc')
            ->get();

        // Add full image URLs to each banner
        $bannersWithUrls = $banners->map(function ($banner) {
            $bannerArray = $banner->toArray();
            $bannerArray['image_path_url'] = $banner->image_path_url;
            return $bannerArray;
        });

        return response()->json([
            'status' => 'success',
            'data' => $bannersWithUrls
        ]);
    }

    /**
     * Display notice items from the customer's admin
     */
    public function notice(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get notice items from the same admin
        $notices = Notice::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $notices
        ]);
    }

    /**
     * Display village items from the customer's admin
     */
    public function village(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get village items from the same admin
        $villages = Village::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $villages
        ]);
    }

    /**
     * Display event items from the customer's admin
     */
    public function event(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        $effectiveCustomerId = $customer->effectiveCustomerId();
        $isViewer = $customer->isFamilyViewer();

        // Get event items from same admin with RSVP status (linked to primary member for Family Viewers)
        $events = Event::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->with([
                'rsvps' => function ($query) use ($effectiveCustomerId) {
                    $query->where('customer_id', $effectiveCustomerId);
                }
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        // Add full image URLs and RSVP status
        $eventsWithUrls = $events->map(function ($event) use ($isViewer) {

            $eventArray = $event->toArray();
            $eventArray['is_read_only'] = $isViewer;

            // Convert image_paths array into full URLs
            $eventArray['image_paths'] = collect($event->image_paths)->map(function ($path) {
                return asset('storage/' . $path);
            })->toArray();

            // Single image full URL
            $eventArray['image_path'] = !empty($event->image_paths[0])
                ? asset('storage/' . $event->image_paths[0])
                : null;

            // RSVP fields
            $eventArray['rsvp_status'] = null;
            $eventArray['rsvp_note'] = null;
            $eventArray['adults_count'] = null;
            $eventArray['children_count'] = null;

            if (isset($eventArray['rsvps']) && count($eventArray['rsvps']) > 0) {

                $rsvp = $eventArray['rsvps'][0];

                $eventArray['rsvp_status'] = $rsvp['status'] ?? null;
                $eventArray['rsvp_note'] = $rsvp['note'] ?? null;
                $eventArray['adults_count'] = $rsvp['adults_count'] ?? null;
                $eventArray['children_count'] = $rsvp['children_count'] ?? null;
            }

            // Remove rsvps array
            unset($eventArray['rsvps']);

            return $eventArray;
        });

        // Current date
        $now = \Carbon\Carbon::now()->startOfDay();

        // Upcoming events
        $upcomingEvents = $eventsWithUrls->filter(function ($event) use ($now) {

            return \Carbon\Carbon::parse($event['posted_date'])
                ->startOfDay()
                ->greaterThanOrEqualTo($now);
        })->values();

        // Past events
        $pastEvents = $eventsWithUrls->filter(function ($event) use ($now) {

            return \Carbon\Carbon::parse($event['posted_date'])
                ->startOfDay()
                ->lessThan($now);
        })->values();

        return response()->json([
            'status' => 'success',
            'data' => [
                'upcoming_events' => $upcomingEvents,
                'past_events' => $pastEvents
            ]
        ]);
    }

    public function news(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // 1. Get active news
        $newsItems = News::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->orderBy('posted_date', 'desc')
            ->get();

        // 2. Identify newly added items unseen by this user
        $unseenIds = News::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->whereDoesntHave('viewers', function ($q) use ($customer) {
                $q->where('user_id', $customer->id);
            })
            ->pluck('id')
            ->toArray();

        $newItemsCount = count($unseenIds);

        // 3. Force insert to pivot table immediately
        if ($newItemsCount > 0) {
            $insertData = [];
            foreach ($unseenIds as $id) {
                $insertData[] = [
                    'user_id' => $customer->id,
                    'news_id' => $id,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ];
            }
            DB::table('news_views')->insertOrIgnore($insertData);
        }

        $newsItemsWithUrls = $newsItems->map(function ($news) {
            $newsArray = $news->toArray();
            $newsArray['image_path_url'] = $news->image_path_url;
            return $newsArray;
        });

        return response()->json([
            'status' => 'success',
            'new_items_count' => $newItemsCount,
            'data' => $newsItemsWithUrls
        ]);
    }

    /**
     * Display support items from the customer's admin
     */
    public function support(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get support items from same admin
        $supports = Support::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->orderBy('created_at', 'desc')
            ->get();

        // Add full APP_URL for image
        $supportsWithUrls = $supports->map(function ($support) {

            $supportArray = $support->toArray();

            // Full image URL
            $supportArray['image'] = !empty($support->image)
                ? asset('storage/' . $support->image)
                : null;

            // Optional extra field
            $supportArray['image_url'] = !empty($support->image)
                ? asset('storage/' . $support->image)
                : null;

            return $supportArray;
        });

        return response()->json([
            'status' => 'success',
            'data' => $supportsWithUrls
        ]);
    }

    /**
     * Display the QR Code and App URL for the customer
     */
    public function qrCode(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get QR code from same admin
        $qrCode = QrCode::where('admin_id', $customer->admin_id)
            ->latest()
            ->first();

        $qrCodeData = null;
        if ($qrCode) {
            $qrCodeData = $qrCode->toArray();
            $qrCodeData['image_url'] = $qrCode->image ? asset('storage/' . $qrCode->image) : null;
        }

        return response()->json([
            'status' => 'success',
            'data' => $qrCodeData
        ]);
    }

    public function supportCategories(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        $categoryName = $request->query('category');

        // If category name is provided
        if ($categoryName) {

            $category = SupportCategory::where('admin_id', $customer->admin_id)
                ->where('name', $categoryName)
                ->with([
                    'supports' => function ($query) {

                        $query->where('status', 'active')
                            ->orderBy('created_at', 'desc');
                    }
                ])
                ->first();

            if (!$category) {

                return response()->json([
                    'status' => 'error',
                    'message' => 'Category not found.'
                ], 404);
            }

            $data = $category->supports->map(function ($support) use ($category) {

                return [

                    'category_id' => $category->id,
                    'category_name' => $category->name,

                    'support_id' => $support->id,
                    'name' => $support->name,
                    'phone' => $support->phone,
                    'status' => $support->status,

                    // Full APP_URL for image
                    'image' => !empty($support->image)
                        ? asset('storage/' . $support->image)
                        : null,

                    // Extra image URL field
                    'image_url' => !empty($support->image)
                        ? asset('storage/' . $support->image)
                        : null,

                    'created_at' => $support->created_at,
                ];
            });

            return response()->json([
                'status' => 'success',
                'data' => $data
            ]);
        }

        // Default category list
        $categories = SupportCategory::where('admin_id', $customer->admin_id)
            ->withCount([
                'supports' => function ($query) {

                    $query->where('status', 'active');
                }
            ])
            ->get()
            ->map(function ($category) {

                return [
                    'id' => $category->id,
                    'category_name' => $category->name,
                    'support_count' => $category->supports_count,
                ];
            });

        return response()->json([
            'status' => 'success',
            'data' => $categories
        ]);
    }

    public function committee(Request $request)
    {

        $customer = Auth::guard('sanctum')->user();



        // Get committee items from the same admin ordered by sort_order

        $committeeMembers = CommitteePerson::where('admin_id', $customer->admin_id)

            ->where('status', 'active')

            ->orderBy('sort_order', 'asc')

            ->get();



        // Convert to array and add full image URL

        $data = $committeeMembers->map(function ($member) {

            $memberArray = $member->toArray();



            if ($member->image_path) {

                $memberArray['image_path'] = (strpos($member->image_path, 'uploads/') === 0)

                    ? url($member->image_path)

                    : url('storage/' . $member->image_path);
            } else {

                $memberArray['image_path'] = null;
            }



            // Add 'image' alias for consistency with other APIs

            $memberArray['image'] = $memberArray['image_path'];



            return $memberArray;
        });



        return response()->json([

            'status' => 'success',

            'data' => $data

        ]);
    }

    /**
     * Display customer plan items for the specific customer
     */
    public function customerPlan(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get customer plan items for the effective primary customer
        $customerPlans = CustomerPlan::with('customer')
            ->where('customer_id', $customer->effectiveCustomerId())
            ->where('status', 'active')
            ->orderBy('created_at', 'desc')
            ->paginate(6); // Show 6 plans per page

        return response()->json([
            'status' => 'success',
            'is_read_only' => $customer->isFamilyViewer(),
            'data' => $customerPlans
        ]);
    }

    /**
     * Display the About Us content for the customer's admin
     */
    public function aboutUs(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Validate that the customer has an admin
        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        // Get the About Us content for the customer's admin
        $aboutUs = $customer->admin->aboutUs;

        // If no About Us content exists, return default data
        if (!$aboutUs) {
            $aboutUs = [
                'description' => 'No information available.',
                'vision' => 'No information available.',
                'mission' => 'No information available.',
                'image_path' => null
            ];
        } else {
            // Only return the fields we need
            $aboutUs = [
                'description' => $aboutUs->description,
                'vision' => $aboutUs->vision,
                'mission' => $aboutUs->mission,
                'image_path' => $aboutUs->image_path
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => $aboutUs
        ]);
    }

    /**
     * Display a specific gallery item from the customer's admin
     */
    public function showGalleryItem(Request $request, $id)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get the specific gallery item from the same admin
        $galleryItem = GalleryItem::where('id', $id)
            ->where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->first();

        // Check if gallery item exists and belongs to the same admin
        if (!$galleryItem) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gallery item not found or access denied.'
            ], 404);
        }

        $galleryItemArray = $galleryItem->toArray();
        $galleryItemArray['image_paths_url'] = $galleryItem->image_paths_url;
        $galleryItemArray['video_paths_url'] = $galleryItem->video_paths_url;

        return response()->json([
            'status' => 'success',
            'data' => $galleryItemArray
        ]);
    }

    /**
     * Display a specific notice item from the customer's admin
     */
    public function showNoticeItem(Request $request, $id)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get the specific notice item from the same admin
        $noticeItem = Notice::where('id', $id)
            ->where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->first();

        // Check if notice item exists and belongs to the same admin
        if (!$noticeItem) {
            return response()->json([
                'status' => 'error',
                'message' => 'Notice item not found or access denied.'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $noticeItem
        ]);
    }

    /**
     * Display a specific support item from the customer's admin
     */
    public function showSupportItem(Request $request, $id)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get the specific support item from the same admin
        $supportItem = Support::where('id', $id)
            ->where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->first();

        // Check if support item exists and belongs to the same admin
        if (!$supportItem) {
            return response()->json([
                'status' => 'error',
                'message' => 'Support item not found or access denied.'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $supportItem
        ]);
    }

    /**
     * Display a specific customer plan item for the customer
     */
    public function showCustomerPlan(Request $request, $id)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get the specific customer plan item for the effective primary customer
        $customerPlan = CustomerPlan::with('customer')
            ->where('id', $id)
            ->where('customer_id', $customer->effectiveCustomerId())
            ->where('status', 'active')
            ->first();

        // Check if customer plan exists and belongs to the customer
        if (!$customerPlan) {
            return response()->json([
                'status' => 'error',
                'message' => 'Customer plan not found or access denied.'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'is_read_only' => $customer->isFamilyViewer(),
            'data' => $customerPlan
        ]);
    }

    /**
     * Display a list of family members for the customer
     */
    public function listFamilyMembers(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get all family members for the effective primary customer
        $familyMembers = FamilyMember::where('customer_id', $customer->effectiveCustomerId())->get();

        // Convert to array to safely manipulate the image URLs uniformally
        $formattedMembers = $familyMembers->toArray();

        foreach ($formattedMembers as &$member) {
            if (!empty($member['image'])) {
                $member['image'] = (strpos($member['image'], 'http') === 0) ? $member['image'] : (
                    (strpos($member['image'], 'uploads/') === 0) ? url($member['image']) : url('storage/' . $member['image'])
                );
            } else {
                $member['image'] = null;
            }
        }

        return response()->json([
            'status' => 'success',
            'is_read_only' => $customer->isFamilyViewer(),
            'data' => $formattedMembers
        ]);
    }

    /**
     * Display details of a specific family member
     */
    public function showFamilyMember(Request $request, $id)
    {
        $customer = Auth::guard('sanctum')->user();

        // Get the specific family member for the effective primary customer
        $familyMember = FamilyMember::where('customer_id', $customer->effectiveCustomerId())
            ->where('id', $id)
            ->first();

        // Check if family member exists and belongs to the customer
        if (!$familyMember) {
            return response()->json([
                'status' => 'error',
                'message' => 'Family member not found or access denied.'
            ], 404);
        }

        $responseData = $familyMember->toArray();

        if (!empty($responseData['image'])) {
            $responseData['image'] = (strpos($responseData['image'], 'http') === 0) ? $responseData['image'] : (
                (strpos($responseData['image'], 'uploads/') === 0) ? url($responseData['image']) : url('storage/' . $responseData['image'])
            );
        } else {
            $responseData['image'] = null;
        }

        return response()->json([
            'status' => 'success',
            'is_read_only' => $customer->isFamilyViewer(),
            'data' => $responseData
        ]);
    }

    /**
     * Create a new family member for the customer
     */
    public function createFamilyMember(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        if ($customer && $customer->isFamilyViewer()) {
            return $this->familyViewerForbidden('add family members');
        }

        $validatedData = $request->validate([
            'name' => 'required|string|max:100',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'relationship' => 'nullable|string|max:100',
            'mobile' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'anniversary_date' => 'nullable|date',
            'gotra' => 'nullable|string|max:100',
            'occupation' => 'nullable|string|max:100',
            'education' => 'nullable|string|max:100',
            'blood_group' => 'nullable|string|max:10',
            'hobbies' => 'nullable|string|max:255',
            'native_place' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'matrimony' => 'nullable|in:1,0,true,false,"1","0"',
            'gender' => 'nullable|string|in:male,female,other',
        ]);

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('uploads/family_members'), $imageName);
            $validatedData['image'] = 'uploads/family_members/' . $imageName;
        }

        $familyMember = new FamilyMember($validatedData);
        $familyMember->customer_id = $customer->id;
        $familyMember->save();

        $responseData = $familyMember->toArray();
        if (!empty($responseData['image'])) {
            $responseData['image'] = url($responseData['image']);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Family member created successfully!',
            'data' => $responseData
        ]);
    }

    /**
     * Update a specific family member for the customer
     */
    /**
     * Update a specific family member for the customer
     */
    public function updateFamilyMember(Request $request, $id)
    {
        $customer = Auth::guard('sanctum')->user();

        if ($customer && $customer->isFamilyViewer()) {
            return $this->familyViewerForbidden('update family members');
        }

        // 1. Get the specific family member belonging to this authenticated customer
        $familyMember = $customer->familyMembers()->where('id', $id)->first();

        if (!$familyMember) {
            return response()->json([
                'status' => 'error',
                'message' => 'Family member not found or access denied.'
            ], 404);
        }

        // 2. Validate input parameters
        $validatedData = $request->validate([
            'name' => 'nullable|string|max:100',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'relationship' => 'nullable|string|max:100',
            'mobile' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'anniversary_date' => 'nullable|date',
            'gotra' => 'nullable|string|max:100',
            'occupation' => 'nullable|string|max:100',
            'education' => 'nullable|string|max:100',
            'blood_group' => 'nullable|string|max:10',
            'hobbies' => 'nullable|string|max:255',
            'native_place' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'matrimony' => 'nullable|in:1,0,true,false,"1","0"',
            'gender' => 'nullable|string|in:male,female,other',
        ]);

        // 3. Force-assign text values manually to bypass any $fillable array issues
        $familyMember->name = $validatedData['name'];
        $familyMember->relationship = $validatedData['relationship'] ?? $familyMember->relationship;
        $familyMember->mobile = $validatedData['mobile'] ?? $familyMember->mobile;
        $familyMember->date_of_birth = $validatedData['date_of_birth'] ?? $familyMember->date_of_birth;
        $familyMember->anniversary_date = $validatedData['anniversary_date'] ?? $familyMember->anniversary_date;
        $familyMember->gotra = $validatedData['gotra'] ?? $familyMember->gotra;
        $familyMember->occupation = $validatedData['occupation'] ?? $familyMember->occupation;
        $familyMember->education = $validatedData['education'] ?? $familyMember->education;
        $familyMember->blood_group = $validatedData['blood_group'] ?? $familyMember->blood_group;
        $familyMember->hobbies = $validatedData['hobbies'] ?? $familyMember->hobbies;
        $familyMember->native_place = $validatedData['native_place'] ?? $familyMember->native_place;
        $familyMember->notes = $validatedData['notes'] ?? $familyMember->notes;
        $familyMember->matrimony = $validatedData['matrimony'] ?? $familyMember->matrimony;
        $familyMember->gender = $validatedData['gender'] ?? $familyMember->gender;

        // 4. Handle incoming file stream updates
        if ($request->hasFile('image')) {
            // Delete old physical file if it exists to clean up storage
            if ($familyMember->image && file_exists(public_path($familyMember->image))) {
                @unlink(public_path($familyMember->image));
            }

            $image = $request->file('image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('uploads/family_members'), $imageName);

            // Set the path directly onto the model property
            $familyMember->image = 'uploads/family_members/' . $imageName;
        }

        // 5. Explicitly execute save to the database
        $familyMember->save();

        // 6. Transform to response array and guarantee full path domain prefixing
        $responseData = $familyMember->toArray();
        if (!empty($responseData['image'])) {
            $responseData['image'] = (strpos($responseData['image'], 'http') === 0)
                ? $responseData['image']
                : url($responseData['image']);
        } else {
            $responseData['image'] = null;
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Family member updated successfully!',
            'data' => $responseData
        ]);
    }

    /**
     * Delete a specific family member for the customer
     */
    public function deleteFamilyMember(Request $request, $id)
    {
        $customer = Auth::guard('sanctum')->user();

        if ($customer && $customer->isFamilyViewer()) {
            return $this->familyViewerForbidden('delete family members');
        }

        // Get the specific family member for the customer
        $familyMember = $customer->familyMembers()->where('id', $id)->first();

        // Check if family member exists and belongs to the customer
        if (!$familyMember) {
            return response()->json([
                'status' => 'error',
                'message' => 'Family member not found or access denied.'
            ], 404);
        }

        $familyMember->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Family member deleted successfully!'
        ]);
    }

    /**
     * Display a list of polls from the customer's admin
     */
    public function listPolls(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();
        $effectiveCustomerId = $customer->effectiveCustomerId();

        // Get polls from the same admin
        $polls = Poll::where('admin_id', $customer->admin_id)
            ->where('active', true)
            ->with([
                'responses' => function ($query) use ($effectiveCustomerId) {
                    $query->where('customer_id', $effectiveCustomerId);
                }
            ])
            ->withCount([
                'responses as yes_count' => function ($query) {
                    $query->where('response', 'yes');
                }
            ])
            ->withCount([
                'responses as no_count' => function ($query) {
                    $query->where('response', 'no');
                }
            ])
            ->withCount([
                'responses as maybe_count' => function ($query) {
                    $query->where('response', 'maybe');
                }
            ])
            ->withCount('responses as total_responses')
            ->latest()
            ->get();

        return response()->json([
            'status' => 'success',
            'is_read_only' => $customer->isFamilyViewer(),
            'can_vote' => !$customer->isFamilyViewer(),
            'data' => $polls
        ]);
    }

    /**
     * Vote on a specific poll
     */
    public function voteOnPoll(Request $request, $pollId)
    {
        $customer = Auth::guard('sanctum')->user();

        if ($customer && $customer->isFamilyViewer()) {
            return $this->familyViewerForbidden('vote on polls');
        }

        // Validate the poll belongs to the customer's admin and is active
        $poll = Poll::where('id', $pollId)
            ->where('admin_id', $customer->admin_id)
            ->where('active', true)
            ->first();

        if (!$poll) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid poll.'
            ], 404);
        }

        // Validate the response
        $validatedData = $request->validate([
            'response' => 'required|in:yes,no,maybe',
        ]);

        // Check if customer has already voted
        $existingVote = PollResponse::where('poll_id', $poll->id)
            ->where('customer_id', $customer->id)
            ->first();

        if ($existingVote) {
            return response()->json([
                'status' => 'error',
                'message' => 'You have already voted on this poll.'
            ], 400);
        }

        // Save the response
        $pollResponse = PollResponse::create([
            'poll_id' => $poll->id,
            'customer_id' => $customer->id,
            'response' => $validatedData['response'],
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Thank you for your vote!',
            'data' => $pollResponse
        ]);
    }

    public function todayBirthdays(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Validate that the customer has an admin
        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        // 1. Get all primary customers with birthdays (Eager loading full village relation like showCustomer)
        $allBirthdays = Customer::primaryMembers()->where('admin_id', $customer->admin_id)
            ->whereNotNull('date_of_birth')
            ->with('village') // Changed from 'village:id,name' to load full schema data
            ->get();

        $today = \Carbon\Carbon::now();
        $todayMonth = $today->month;
        $todayDay = $today->day;
        $todayCount = 0;

        $birthdayTemplates = GreetingTemplate::where('admin_id', $customer->admin_id)
            ->active()
            ->whereIn('type', ['birthday', 'custom'])
            ->orderBy('id')
            ->get();

        $monthNames = [
            1 => 'January',
            2 => 'February',
            3 => 'March',
            4 => 'April',
            5 => 'May',
            6 => 'June',
            7 => 'July',
            8 => 'August',
            9 => 'September',
            10 => 'October',
            11 => 'November',
            12 => 'December'
        ];

        // Initialize all 12 months with empty standard structural objects
        $finalData = [];
        foreach ($monthNames as $num => $name) {
            $finalData[$name] = new \stdClass();
        }

        // 2. Format dates, append contextual keys, filter, and sort
        $processedBirthdays = $allBirthdays->map(function ($item) use ($todayMonth, $todayDay, &$todayCount, $monthNames, $today, $birthdayTemplates) {
            $dob = \Carbon\Carbon::parse($item->date_of_birth);

            // Check if the birthday is exactly TODAY
            if ($dob->month === $todayMonth && $dob->day === $todayDay) {
                $todayCount++;
                $item->is_birthday_today = true;
                $item->rendered_templates = $birthdayTemplates->map(fn(GreetingTemplate $tpl) => [
                    'template_id' => $tpl->id,
                    'type' => $tpl->type,
                    'title' => $tpl->title,
                    'rendered_message' => $tpl->renderForRecipient($item->name, $today->format('d M Y')),
                ])->values();
            } else {
                $item->is_birthday_today = false;
            }

            // Structural extensions to match the application dashboard rules
            $item->birth_month_name = $monthNames[$dob->month];
            $item->birth_month_num = $dob->month;
            $item->birth_day = $dob->day;

            // Dynamic display timeline index grouping string
            $item->birthday_group_date = sprintf('%02d-%02d-%d', $dob->day, $dob->month, $today->year);

            // Convert birth dates to structured ISO format
            $item->date_of_birth = $dob->toIso8601String();

            // Ensure standard object structural fields exist safely in the response payload
            if (!isset($item->anniversary_date)) {
                $item->anniversary_date = null;
            }

            return $item;
        })
            // Filter out past birthdays for the current month
            ->filter(function ($item) use ($todayMonth, $todayDay) {
                if ($item->birth_month_num === $todayMonth) {
                    return $item->birth_day >= $todayDay;
                }
                return true;
            })
            // Sort chronologically by calendar day
            ->sortBy('birth_day');

        // 3. Group data collections chronologically
        $groupedByMonthNum = $processedBirthdays->groupBy('birth_month_num');

        foreach ($groupedByMonthNum as $monthNum => $monthGroup) {
            $monthName = $monthNames[$monthNum];

            // Group customers into key-value pairs matching their upcoming milestone date
            $dateGroupings = $monthGroup->groupBy('birthday_group_date')->map(function ($customersOnDate) {
                return $customersOnDate->values()->all();
            });

            $finalData[$monthName] = $dateGroupings;
        }

        return response()->json([
            'status' => 'success',
            'today_count' => $todayCount,
            'templates' => $birthdayTemplates,
            'data' => $finalData
        ]);
    }

    /**
     * Get today's anniversaries from admin-added customers
     */
    public function todayAnniversaries(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Validate that the customer has an admin
        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        // 1. Get all primary customers with anniversaries (Eager loading full village relation like showCustomer)
        $allAnniversaries = Customer::primaryMembers()->where('admin_id', $customer->admin_id)
            ->whereNotNull('anniversary_date')
            ->with('village') // Loads full schema structural properties
            ->get();

        $today = \Carbon\Carbon::now();
        $todayMonth = $today->month;
        $todayDay = $today->day;
        $todayCount = 0;

        $anniversaryTemplates = GreetingTemplate::where('admin_id', $customer->admin_id)
            ->active()
            ->whereIn('type', ['anniversary', 'custom'])
            ->orderBy('id')
            ->get();

        // Array to map month numbers to their full text names
        $monthNames = [
            1 => 'January',
            2 => 'February',
            3 => 'March',
            4 => 'April',
            5 => 'May',
            6 => 'June',
            7 => 'July',
            8 => 'August',
            9 => 'September',
            10 => 'October',
            11 => 'November',
            12 => 'December'
        ];

        // Initialize all 12 months with empty standard structural objects
        $finalData = [];
        foreach ($monthNames as $num => $name) {
            $finalData[$name] = new \stdClass(); // Uses standard object class so empty months output as {} instead of []
        }

        // 2. Format dates, append contextual keys, filter, and sort
        $processedAnniversaries = $allAnniversaries->map(function ($item) use ($todayMonth, $todayDay, &$todayCount, $monthNames, $today, $anniversaryTemplates) {
            $anniversaryDate = \Carbon\Carbon::parse($item->anniversary_date);

            // Check if the anniversary is exactly TODAY
            if ($anniversaryDate->month === $todayMonth && $anniversaryDate->day === $todayDay) {
                $todayCount++;
                $item->is_anniversary_today = true;
                $item->rendered_templates = $anniversaryTemplates->map(fn(GreetingTemplate $tpl) => [
                    'template_id' => $tpl->id,
                    'type' => $tpl->type,
                    'title' => $tpl->title,
                    'rendered_message' => $tpl->renderForRecipient($item->name, $today->format('d M Y')),
                ])->values();
            } else {
                $item->is_anniversary_today = false;
            }

            // Structural extensions to match the application dashboard rules
            $item->anniversary_month_name = $monthNames[$anniversaryDate->month];
            $item->anniversary_month_num = $anniversaryDate->month;
            $item->anniversary_day = $anniversaryDate->day;

            // Dynamic display timeline index grouping string
            $item->anniversary_group_date = sprintf('%02d-%02d-%d', $anniversaryDate->day, $anniversaryDate->month, $today->year);

            // Convert anniversary dates to structured ISO format
            $item->anniversary_date = $anniversaryDate->toIso8601String();

            // Ensure standard object structural fields exist safely in the response payload
            if (!isset($item->date_of_birth)) {
                $item->date_of_birth = null;
            }

            return $item;
        })
            // Filter out past anniversaries for the current month
            ->filter(function ($item) use ($todayMonth, $todayDay) {
                if ($item->anniversary_month_num === $todayMonth) {
                    return $item->anniversary_day >= $todayDay;
                }
                return true;
            })
            // Sort chronologically by calendar day
            ->sortBy('anniversary_day');

        // 3. Group data collections chronologically
        $groupedByMonthNum = $processedAnniversaries->groupBy('anniversary_month_num');

        foreach ($groupedByMonthNum as $monthNum => $monthGroup) {
            $monthName = $monthNames[$monthNum];

            // Group customers into key-value pairs matching their upcoming milestone date
            $dateGroupings = $monthGroup->groupBy('anniversary_group_date')->map(function ($customersOnDate) {
                return $customersOnDate->values()->all();
            });

            $finalData[$monthName] = $dateGroupings;
        }

        return response()->json([
            'status' => 'success',
            'today_count' => $todayCount, // Total count for dashboard badges
            'templates' => $anniversaryTemplates,
            'data' => $finalData
        ]);
    }

    /**
     * Get admin-created birthday/anniversary/custom templates along with today's celebrants
     * and pre-rendered messages containing each celebrant's name.
     */
    public function greetingTemplates(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.',
            ], 400);
        }

        $validated = $request->validate([
            'type' => 'nullable|in:birthday,anniversary,custom',
        ]);

        $typeFilter = $validated['type'] ?? null;

        $templateQuery = GreetingTemplate::where('admin_id', $customer->admin_id)
            ->active()
            ->orderBy('type')
            ->orderBy('id');

        if ($typeFilter) {
            $templateQuery->where('type', $typeFilter);
        }

        $templates = $templateQuery->get();

        $today = Carbon::now();
        $dateText = $today->format('d M Y');

        $members = Customer::primaryMembers()
            ->where('admin_id', $customer->admin_id)
            ->select('id', 'name', 'mobile', 'image', 'date_of_birth', 'anniversary_date')
            ->get();

        $birthdayTemplates = $templates->whereIn('type', ['birthday', 'custom'])->values();
        $anniversaryTemplates = $templates->whereIn('type', ['anniversary', 'custom'])->values();

        $todayBirthdays = $members->filter(
            fn(Customer $m) => $m->date_of_birth && $m->date_of_birth->month === $today->month && $m->date_of_birth->day === $today->day
        )->map(function (Customer $m) use ($birthdayTemplates, $dateText) {
            return [
                'id' => $m->id,
                'name' => $m->name,
                'mobile' => $m->mobile,
                'image_url' => $m->image_url,
                'date_of_birth' => $m->date_of_birth?->format('Y-m-d'),
                'rendered_templates' => $birthdayTemplates->map(fn(GreetingTemplate $tpl) => [
                    'template_id' => $tpl->id,
                    'type' => $tpl->type,
                    'title' => $tpl->title,
                    'rendered_message' => $tpl->renderForRecipient($m->name, $dateText),
                ])->values(),
            ];
        })->values();

        $todayAnniversaries = $members->filter(
            fn(Customer $m) => $m->anniversary_date && $m->anniversary_date->month === $today->month && $m->anniversary_date->day === $today->day
        )->map(function (Customer $m) use ($anniversaryTemplates, $dateText) {
            return [
                'id' => $m->id,
                'name' => $m->name,
                'mobile' => $m->mobile,
                'image_url' => $m->image_url,
                'anniversary_date' => $m->anniversary_date?->format('Y-m-d'),
                'rendered_templates' => $anniversaryTemplates->map(fn(GreetingTemplate $tpl) => [
                    'template_id' => $tpl->id,
                    'type' => $tpl->type,
                    'title' => $tpl->title,
                    'rendered_message' => $tpl->renderForRecipient($m->name, $dateText),
                ])->values(),
            ];
        })->values();

        $isViewer = $customer->isFamilyViewer();

        return response()->json([
            'status' => 'success',
            'is_read_only' => $isViewer,
            'can_send_wish' => !$isViewer,
            'data' => [
                'templates' => $templates->values(),
                'today_birthdays' => $todayBirthdays,
                'today_anniversaries' => $todayAnniversaries,
            ],
        ]);
    }

    /**
     * Fetch active templates pre-rendered for a specific member ({memberId}), optionally filtered by type or custom name.
     */
    public function greetingTemplatesForMember(Request $request, int $memberId)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.',
            ], 400);
        }

        $validated = $request->validate([
            'type' => 'nullable|in:birthday,anniversary,custom',
            'name' => 'nullable|string|max:150',
        ]);

        $member = Customer::primaryMembers()
            ->where('id', $memberId)
            ->where('admin_id', $customer->admin_id)
            ->select('id', 'name', 'mobile', 'image', 'date_of_birth', 'anniversary_date')
            ->first();

        if (!$member) {
            return response()->json([
                'status' => 'error',
                'message' => 'Member not found.',
            ], 404);
        }

        $typeFilter = $validated['type'] ?? null;
        $displayName = !empty($validated['name']) ? trim((string) $validated['name']) : $member->name;

        $templateQuery = GreetingTemplate::where('admin_id', $customer->admin_id)
            ->active()
            ->orderBy('type')
            ->orderBy('id');

        if ($typeFilter) {
            $templateQuery->where('type', $typeFilter);
        }

        $today = Carbon::now();
        $dateText = $today->format('d M Y');

        $templates = $templateQuery->get()->map(function (GreetingTemplate $tpl) use ($displayName, $dateText) {
            return [
                'id' => $tpl->id,
                'type' => $tpl->type,
                'title' => $tpl->title,
                'message' => $tpl->message,
                'rendered_message' => $tpl->renderForRecipient($displayName, $dateText),
            ];
        })->values();

        $isBirthdayToday = (bool) ($member->date_of_birth
            && $member->date_of_birth->month === $today->month
            && $member->date_of_birth->day === $today->day);

        $isAnniversaryToday = (bool) ($member->anniversary_date
            && $member->anniversary_date->month === $today->month
            && $member->anniversary_date->day === $today->day);

        $isViewer = $customer->isFamilyViewer();

        return response()->json([
            'status' => 'success',
            'is_read_only' => $isViewer,
            'can_send_wish' => !$isViewer,
            'data' => [
                'member' => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'display_name' => $displayName,
                    'mobile' => $member->mobile,
                    'image_url' => $member->image_url,
                    'date_of_birth' => $member->date_of_birth?->format('Y-m-d'),
                    'anniversary_date' => $member->anniversary_date?->format('Y-m-d'),
                    'is_birthday_today' => $isBirthdayToday,
                    'is_anniversary_today' => $isAnniversaryToday,
                ],
                'templates' => $templates,
            ],
        ]);
    }

    /**
     * Route wrapper allowing frontend apps to POST directly to /greeting-templates/{memberId}.
     */
    public function sendGreetingWishForMember(Request $request, int $memberId)
    {
        $request->merge(['recipient_customer_id' => $memberId]);

        return $this->sendGreetingWish($request);
    }

    /**
     * Compose and send a birthday/anniversary/custom wish using an admin template or a custom message,
     * automatically personalizing it with the recipient's name.
     */
    public function sendGreetingWish(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.',
            ], 400);
        }

        if ($customer->isFamilyViewer()) {
            return $this->familyViewerForbidden('send birthday or anniversary wishes');
        }

        $validated = $request->validate([
            'recipient_customer_id' => 'required|integer',
            'type' => 'nullable|in:birthday,anniversary,custom',
            'template_id' => 'nullable|integer',
            'custom_message' => 'nullable|string|max:1000',
            'message' => 'nullable|string|max:1000',
            'name' => 'nullable|string|max:150',
        ]);

        $recipient = Customer::primaryMembers()
            ->where('id', (int) $validated['recipient_customer_id'])
            ->where('admin_id', $customer->admin_id)
            ->first();

        if (!$recipient) {
            return response()->json([
                'status' => 'error',
                'message' => 'Recipient member not found.',
            ], 404);
        }

        $customMessage = trim((string) ($validated['custom_message'] ?? ($validated['message'] ?? '')));
        $template = null;

        if (!empty($validated['template_id'])) {
            $template = GreetingTemplate::where('id', (int) $validated['template_id'])
                ->where('admin_id', $customer->admin_id)
                ->active()
                ->first();

            if (!$template) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Greeting template not found or inactive.',
                ], 404);
            }
        }

        if (!$template && $customMessage === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Please select a template_id or write a message.',
            ], 422);
        }

        $wishType = $validated['type'] ?? ($template?->type ?? 'custom');
        $displayName = !empty($validated['name']) ? trim((string) $validated['name']) : $recipient->name;
        $dateText = Carbon::now()->format('d M Y');
        $rawText = $customMessage !== '' ? $customMessage : $template->message;
        $renderedMessage = GreetingTemplate::renderMessage($rawText, $displayName, $dateText, true);

        $notificationType = $wishType . '_wish';
        $fullNotificationMessage = $renderedMessage . ' — From ' . $customer->name;

        Notification::create([
            'customer_id' => $recipient->id,
            'type' => $notificationType,
            'message' => $fullNotificationMessage,
            'related_id' => $customer->id,
            'related_type' => 'customer',
        ]);

        try {
            app(RealTimeNotificationService::class)->sendRealTimeNotification(
                $recipient->id,
                $notificationType,
                $fullNotificationMessage,
                [
                    'sender_id' => $customer->id,
                    'sender_name' => $customer->name,
                    'template_id' => $template?->id,
                ]
            );
        } catch (\Throwable $e) {
            // Do not fail API wish response if Firebase push is not configured
        }

        $cleanMobile = preg_replace('/\D+/', '', (string) ($recipient->mobile ?? ''));
        $whatsappUrl = $cleanMobile
            ? 'https://wa.me/' . (strlen($cleanMobile) === 10 ? '91' . $cleanMobile : $cleanMobile) . '?text=' . rawurlencode($renderedMessage)
            : null;

        return response()->json([
            'status' => 'success',
            'message' => 'Wish message prepared and sent successfully.',
            'data' => [
                'recipient_customer_id' => $recipient->id,
                'recipient_name' => $displayName,
                'sender_name' => $customer->name,
                'type' => $wishType,
                'template_id' => $template?->id,
                'rendered_message' => $renderedMessage,
                'whatsapp_share_url' => $whatsappUrl,
            ],
        ]);
    }

    public function dashboardCounters(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json(['status' => 'error', 'message' => 'Invalid session.'], 400);
        }

        $galleryCount = GalleryItem::where('admin_id', $customer->admin_id)->where('status', 'active')
            ->whereDoesntHave('viewers', function ($q) use ($customer) {
                $q->where('user_id', $customer->id);
            })->count();

        $eventCount = Event::where('admin_id', $customer->admin_id)->where('status', 'active')
            ->whereDoesntHave('viewers', function ($q) use ($customer) {
                $q->where('user_id', $customer->id);
            })->count();

        $newsCount = News::where('admin_id', $customer->admin_id)->where('status', 'active')
            ->whereDoesntHave('viewers', function ($q) use ($customer) {
                $q->where('user_id', $customer->id);
            })->count();

        $committeeCount = CommitteePerson::where('admin_id', $customer->admin_id)->where('status', 'active')
            ->whereDoesntHave('viewers', function ($q) use ($customer) {
                $q->where('user_id', $customer->id);
            })->count();

        $customerCount = Customer::primaryMembers()->where('admin_id', $customer->admin_id)
            ->whereDoesntHave('viewers', function ($q) use ($customer) {
                $q->where('user_id', $customer->id);
            })->count();

        $openEventProgrammesCount = EventProgramme::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->whereDate('last_confirmation_date', '>=', Carbon::today())
            ->count();

        return response()->json([
            'status' => 'success',
            'counters' => [
                'new_gallery_count' => $galleryCount,
                'new_event_count' => $eventCount,
                'new_news_count' => $newsCount,
                'new_committee_count' => $committeeCount,
                'new_customer_count' => $customerCount,
                'open_event_programmes_count' => $openEventProgrammesCount,
            ]
        ]);
    }


    /**
     * Get all unique business names from customers
     */
    public function getBusinessCategories(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        // Get unique business types and transform them into objects
        $categories = Customer::where('admin_id', $customer->admin_id)
            ->whereNotNull('business_type')
            ->where('business_type', '!=', '')
            ->distinct()
            ->orderBy('business_type', 'asc')
            ->pluck('business_type')
            ->map(function ($type, $index) {
                return [
                    'id' => $index + 1, // Generate a temporary ID for the list
                    'category_name' => $type
                ];
            });

        return response()->json([
            'status' => 'success',
            'data' => $categories
        ]);
    }

    /**
     * Get business names - Updated to filter by category object name
     * Call this as: api/customer/business-names?category=busines
     */
    public function getBusinessNames(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        // Get the category from the request (sent when you click the list item)
        $category = $request->query('category');
        $search = $request->query('search');

        $query = Customer::where('admin_id', $customer->admin_id)
            ->whereNotNull('business_name')
            ->where('business_name', '!=', '');

        // IF CATEGORY IS CLICKED: filter the results
        if ($category) {
            $query->where('business_name', $category);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('business_name', 'LIKE', '%' . $search . '%')
                    ->orWhere('mobile', 'LIKE', '%' . $search . '%');
            });
        }

        $businessNames = $query->selectRaw('business_name, business_type, product_service, office_address, mobile, name, COUNT(*) as count')
            ->groupBy('business_name', 'business_type', 'product_service', 'office_address', 'mobile', 'name')
            ->orderBy('business_name', 'asc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $businessNames
        ]);
    }

    /**
     * Get customers filtered by business name
     */
    public function getCustomersByBusinessName(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        $businessName = $request->query('business_name');

        if (!$businessName) {
            return response()->json([
                'status' => 'error',
                'message' => 'Business name is required.'
            ], 400);
        }

        $customers = Customer::where('admin_id', $customer->admin_id)
            ->where('business_name', $businessName)
            ->select('id', 'name', 'mobile', 'whatsapp', 'email', 'business_name', 'business_type', 'product_service', 'office_address', 'village_id')
            ->with('village:id,name')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $customers
        ]);
    }

    /**
     * Get all customers grouped by business name
     */
    public function getCustomersByBusinessCategories(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        $customers = Customer::where('admin_id', $customer->admin_id)
            ->whereNotNull('business_name')
            ->where('business_name', '!=', '')
            ->select('id', 'name', 'mobile', 'whatsapp', 'email', 'business_name', 'business_type', 'product_service', 'office_address', 'village_id')
            ->with('village:id,name')
            ->get();

        $result = $customers->groupBy('business_name')->map(function ($items, $key) {
            return [
                'business_name' => $key,
                'count' => $items->count(),
                'customers' => $items
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'data' => $result
        ]);
    }

    /**
     * Get customers by specific business name (Route parameter)
     */
    public function getBusinessByName(Request $request, $business)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        $customers = Customer::where('admin_id', $customer->admin_id)
            ->where('business_name', $business)
            ->select('id', 'name', 'mobile', 'whatsapp', 'email', 'business_name', 'business_type', 'product_service', 'office_address', 'village_id')
            ->with('village:id,name')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $customers
        ]);
    }

    /**
     * Accept or reject an event
     */
    public function respondToEvent(Request $request, $eventId)
    {
        $customer = Auth::guard('sanctum')->user();

        // Validate that the customer has an admin
        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        if ($customer->isFamilyViewer()) {
            return $this->familyViewerForbidden('respond to or register for events');
        }

        // Validate the event exists and belongs to the same admin
        $event = Event::where('id', $eventId)
            ->where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->first();

        if (!$event) {
            return response()->json([
                'status' => 'error',
                'message' => 'Event not found or access denied.'
            ], 404);
        }

        // Validate request data
        $validatedData = $request->validate([
            'status' => 'required|in:accepted,declined,maybe',
            'note' => 'nullable|string|max:500'
        ]);

        // Only require adults_count and children_count for accepted status
        if ($request->status === 'accepted') {
            $request->validate([
                'adults_count' => 'required|integer|min:0',
                'children_count' => 'required|integer|min:0'
            ]);
        }

        // Create or update RSVP
        $rsvp = EventRSVP::updateOrCreate(
            [
                'event_id' => $event->id,
                'customer_id' => $customer->id
            ],
            [
                'status' => $validatedData['status'],
                'note' => $validatedData['note'] ?? null,
                'adults_count' => $request->adults_count ?? 0,
                'children_count' => $request->children_count ?? 0
            ]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Event response recorded successfully.',
            'data' => $rsvp
        ]);
    }

    /**
     * Get RSVP status for a specific event
     */
    public function getEventResponse(Request $request, $eventId)
    {
        $customer = Auth::guard('sanctum')->user();

        // Validate that the customer has an admin
        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        // Validate the event exists and belongs to the same admin
        $event = Event::where('id', $eventId)
            ->where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->first();

        if (!$event) {
            return response()->json([
                'status' => 'error',
                'message' => 'Event not found or access denied.'
            ], 404);
        }

        // Get RSVP status (linked to primary member for Family Viewers)
        $rsvp = EventRSVP::where('event_id', $event->id)
            ->where('customer_id', $customer->effectiveCustomerId())
            ->first();

        return response()->json([
            'status' => 'success',
            'is_read_only' => $customer->isFamilyViewer(),
            'data' => $rsvp
        ]);
    }

    /**
     * List active event registration programmes for the authenticated customer's admin.
     */
    public function eventProgrammes(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.',
            ], 400);
        }

        $effectiveCustomerId = $customer->effectiveCustomerId();
        $isViewer = $customer->isFamilyViewer();
        $today = Carbon::today()->format('Y-m-d');
        $perPage = min(50, max(1, (int) $request->input('per_page', 10)));

        $primaryCustomer = $isViewer
            ? (Customer::find($effectiveCustomerId) ?? $customer)
            : $customer;
        $familyMembers = FamilyMember::where('customer_id', $effectiveCustomerId)->get();

        $upcomingPaginator = EventProgramme::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->whereDate('programme_date', '>=', $today)
            ->with([
                'registrations' => function ($query) use ($effectiveCustomerId) {
                    $query->where('customer_id', $effectiveCustomerId)->with('members');
                }
            ])
            ->orderBy('programme_date', 'asc')
            ->paginate($perPage, ['*'], 'upcoming_page');

        $pastPaginator = EventProgramme::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->whereDate('programme_date', '<', $today)
            ->with([
                'registrations' => function ($query) use ($effectiveCustomerId) {
                    $query->where('customer_id', $effectiveCustomerId)->with('members');
                }
            ])
            ->orderBy('programme_date', 'desc')
            ->paginate($perPage, ['*'], 'past_page');

        $upcoming = collect($upcomingPaginator->items())
            ->map(fn(EventProgramme $p) => $this->formatEventProgramme($p, $isViewer, $primaryCustomer, $familyMembers))
            ->values();

        $past = collect($pastPaginator->items())
            ->map(fn(EventProgramme $p) => $this->formatEventProgramme($p, $isViewer, $primaryCustomer, $familyMembers))
            ->values();

        return response()->json([
            'status' => 'success',
            'is_read_only' => $isViewer,
            'data' => [
                'upcoming_programmes' => $upcoming,
                'past_programmes' => $past,
                'upcoming_pagination' => [
                    'current_page' => $upcomingPaginator->currentPage(),
                    'last_page' => $upcomingPaginator->lastPage(),
                    'per_page' => $upcomingPaginator->perPage(),
                    'total' => $upcomingPaginator->total(),
                ],
                'past_pagination' => [
                    'current_page' => $pastPaginator->currentPage(),
                    'last_page' => $pastPaginator->lastPage(),
                    'per_page' => $pastPaginator->perPage(),
                    'total' => $pastPaginator->total(),
                ],
            ],
        ]);
    }

    /**
     * Show a single active event registration programme and the customer's registration.
     */
    public function showEventProgramme(Request $request, int $id)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.',
            ], 400);
        }

        $effectiveCustomerId = $customer->effectiveCustomerId();
        $isViewer = $customer->isFamilyViewer();

        $primaryCustomer = $isViewer
            ? (Customer::find($effectiveCustomerId) ?? $customer)
            : $customer;
        $familyMembers = FamilyMember::where('customer_id', $effectiveCustomerId)->get();

        $programme = EventProgramme::where('id', $id)
            ->where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->with([
                'registrations' => function ($query) use ($effectiveCustomerId) {
                    $query->where('customer_id', $effectiveCustomerId)->with('members');
                }
            ])
            ->first();

        if (!$programme) {
            return response()->json([
                'status' => 'error',
                'message' => 'Event programme not found or access denied.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'is_read_only' => $isViewer,
            'data' => $this->formatEventProgramme($programme, $isViewer, $primaryCustomer, $familyMembers),
        ]);
    }

    /**
     * Accept (with counts/meals/transport) or reject an event registration programme.
     */
    public function registerEventProgramme(Request $request, int $id)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.',
            ], 400);
        }

        if ($customer->isFamilyViewer()) {
            return $this->familyViewerForbidden('accept, reject, or modify event registrations');
        }

        $programme = EventProgramme::where('id', $id)
            ->where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->first();

        if (!$programme) {
            return response()->json([
                'status' => 'error',
                'message' => 'Event programme not found or access denied.',
            ], 404);
        }

        if (!$programme->is_registration_open) {
            return response()->json([
                'status' => 'error',
                'message' => 'Registration and modifications are locked after ' . $programme->last_confirmation_date?->format('Y-m-d') . '. Please contact the coordinator (' . $programme->coordinator_name . ': ' . $programme->coordinator_contact . ').',
            ], 403);
        }

        $request->validate([
            'status' => 'nullable|in:confirmed,accepted,cancelled,rejected,declined',
        ]);

        $rawStatus = strtolower((string) $request->input('status', 'confirmed'));
        $isReject = in_array($rawStatus, ['cancelled', 'rejected', 'declined'], true);

        $registrationService = app(EventProgrammeRegistrationService::class);

        if ($isReject) {
            $validated = $request->validate([
                'notes' => 'nullable|string|max:1000',
            ]);

            $registration = $registrationService->saveRegistration(
                $programme,
                $customer,
                [
                    'status' => 'cancelled',
                    'adults_count' => 0,
                    'children_count' => 0,
                    'jain_meals_count' => 0,
                    'pre_sunset_meals_count' => 0,
                    'transport_preference' => 'self',
                    'notes' => $validated['notes'] ?? null,
                ],
                null,
                false
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Event registration rejected/cancelled successfully.',
                'data' => $registration,
            ]);
        }

        if ($request->has('attendees')) {
            $validated = $request->validate([
                'attendees' => 'required|array|min:1',
                'attendees.*.is_self' => 'nullable|boolean',
                'attendees.*.id' => 'nullable|integer',
                'attendees.*.family_member_id' => 'nullable|integer',
                'attendees.*.name' => 'nullable|string|max:150',
                'attendees.*.mobile' => 'nullable|string|max:30',
                'attendees.*.attending' => 'nullable|boolean',
                'attendees.*.person_type' => 'nullable|in:adult,child',
                'attendees.*.breakfast' => 'nullable|boolean',
                'attendees.*.lunch' => 'nullable|boolean',
                'attendees.*.snacks' => 'nullable|boolean',
                'attendees.*.dinner' => 'nullable|boolean',
                'attendees.*.jain_food' => 'nullable|boolean',
                'attendees.*.pre_sunset_meal' => 'nullable|boolean',
                'attendees.*.transport_preference' => 'nullable|in:mmlp,self',
                'attendees.*.transport_option_key' => 'nullable|string|max:50',
                'payment_reference' => 'nullable|string|max:120',
                'payment_screenshot' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
                'notes' => 'nullable|string|max:1000',
            ]);
        } else {
            $validated = $request->validate([
                'adults_count' => 'required|integer|min:0',
                'children_count' => 'required|integer|min:0',
                'jain_meals_count' => 'nullable|integer|min:0',
                'pre_sunset_meals_count' => 'nullable|integer|min:0',
                'breakfast_count' => 'nullable|integer|min:0',
                'lunch_count' => 'nullable|integer|min:0',
                'dinner_count' => 'nullable|integer|min:0',
                'snacks_count' => 'nullable|integer|min:0',
                'transport_preference' => 'nullable|in:mmlp,self',
                'mmlp_transport_count' => 'nullable|integer|min:0',
                'payment_reference' => 'nullable|string|max:120',
                'payment_screenshot' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
                'notes' => 'nullable|string|max:1000',
            ]);
        }

        $existingRegistration = EventProgrammeRegistration::where('event_programme_id', $programme->id)
            ->where('customer_id', $customer->id)
            ->first();
        $isUpdatingConfirmed = $existingRegistration && $existingRegistration->status === 'confirmed';

        $validated['status'] = 'confirmed';

        $registration = $registrationService->saveRegistration(
            $programme,
            $customer,
            $validated,
            $request->file('payment_screenshot'),
            false
        );

        return response()->json([
            'status' => 'success',
            'message' => $isUpdatingConfirmed
                ? $customer->name . ' Event registration updated successfully.'
                : $customer->name . ' Event registration successfully.',
            'data' => $registration,
        ]);
    }

    /**
     * Submit or update payment proof (payment_reference / payment_screenshot) and notes
     * for an existing confirmed registration (primary member only).
     */
    public function updateEventProgrammePayment(Request $request, int $id)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.',
            ], 400);
        }

        if ($customer->isFamilyViewer()) {
            return $this->familyViewerForbidden('submit or update event payments');
        }

        $programme = EventProgramme::where('id', $id)
            ->where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->first();

        if (!$programme) {
            return response()->json([
                'status' => 'error',
                'message' => 'Event programme not found or access denied.',
            ], 404);
        }

        if (!$programme->is_registration_open) {
            return response()->json([
                'status' => 'error',
                'message' => 'Modifications are locked after ' . $programme->last_confirmation_date?->format('Y-m-d') . '. Please contact the coordinator (' . $programme->coordinator_name . ': ' . $programme->coordinator_contact . ').',
            ], 403);
        }

        $registration = EventProgrammeRegistration::where('event_programme_id', $programme->id)
            ->where('customer_id', $customer->id)
            ->where('status', 'confirmed')
            ->first();

        if (!$registration) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please confirm/accept your event registration before updating payment details.',
            ], 422);
        }

        $validated = $request->validate([
            'payment_reference' => 'nullable|string|max:120',
            'payment_screenshot' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'notes' => 'nullable|string|max:1000',
        ]);

        if (
            !$request->hasFile('payment_screenshot')
            && !$request->exists('payment_reference')
            && !$request->exists('notes')
        ) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide payment_reference, payment_screenshot, or notes.',
            ], 422);
        }

        if (
            $programme->is_paid
            && $registration->payment_status === 'paid'
            && ($request->filled('payment_reference') || $request->hasFile('payment_screenshot'))
        ) {
            return response()->json([
                'status' => 'error',
                'message' => 'Payment is already verified and locked.',
            ], 422);
        }

        $updated = app(EventProgrammeRegistrationService::class)->updatePayment(
            $programme,
            $registration,
            $validated,
            $request->file('payment_screenshot')
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Event payment details updated successfully.',
            'data' => $updated,
        ]);
    }

    /**
     * Cancel / reject an event registration programme (before last_confirmation_date).
     */
    public function cancelEventProgramme(Request $request, int $id)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.',
            ], 400);
        }

        if ($customer->isFamilyViewer()) {
            return $this->familyViewerForbidden('cancel or reject event registrations');
        }

        $programme = EventProgramme::where('id', $id)
            ->where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->first();

        if (!$programme) {
            return response()->json([
                'status' => 'error',
                'message' => 'Event programme not found or access denied.',
            ], 404);
        }

        if (!$programme->is_registration_open) {
            return response()->json([
                'status' => 'error',
                'message' => 'Modifications are locked after the confirmation deadline. Please contact the coordinator.',
            ], 403);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        $registration = app(EventProgrammeRegistrationService::class)->saveRegistration(
            $programme,
            $customer,
            [
                'status' => 'cancelled',
                'adults_count' => 0,
                'children_count' => 0,
                'jain_meals_count' => 0,
                'pre_sunset_meals_count' => 0,
                'transport_preference' => 'self',
                'notes' => $validated['notes'] ?? null,
            ],
            null,
            false
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Event registration cancelled successfully.',
            'data' => $registration,
        ]);
    }

    private function formatEventProgramme(
        EventProgramme $programme,
        bool $isViewer = false,
        ?Customer $primaryCustomer = null,
        $familyMembers = null
    ): array {
        $myRegistration = $programme->registrations->first();
        $transportOptions = $programme->getTransportOptions();

        $householdMembers = [];
        if ($primaryCustomer) {
            $householdMembers = $this->buildHouseholdMembersForProgramme(
                $primaryCustomer,
                collect($familyMembers ?? []),
                $programme,
                $myRegistration
            );
        }

        return [
            'id' => $programme->id,
            'name' => $programme->name,
            'programme_date' => $programme->programme_date?->format('Y-m-d'),
            'venue' => $programme->venue,
            'arrival_at' => $programme->arrival_at?->toIso8601String(),
            'departure_at' => $programme->departure_at?->toIso8601String(),
            'schedule' => $programme->schedule,
            'food_arrangements' => [
                'breakfast' => (bool) $programme->has_breakfast,
                'lunch' => (bool) $programme->has_lunch,
                'dinner' => (bool) $programme->has_dinner,
                'snacks' => (bool) $programme->has_snacks,
                'included_meals' => $programme->getIncludedMealsList(),
                'jain_food_available' => (bool) $programme->jain_food_available,
                'pre_sunset_meal_available' => (bool) $programme->pre_sunset_meal_available,
                'pre_sunset_notes' => $programme->pre_sunset_notes,
                'food_notes' => $programme->food_notes,
            ],
            'transport_arrangements' => [
                'mode' => $programme->transport_mode,
                'mode_label' => $programme->transport_mode_label,
                'details' => $programme->transport_details,
                'options' => $transportOptions,
            ],
            'available_options' => [
                'breakfast' => (bool) $programme->has_breakfast,
                'lunch' => (bool) $programme->has_lunch,
                'snacks' => (bool) $programme->has_snacks,
                'dinner' => (bool) $programme->has_dinner,
                'jain_food' => (bool) $programme->jain_food_available,
                'pre_sunset_meal' => (bool) $programme->pre_sunset_meal_available,
                'transport_choices' => $transportOptions,
            ],
            'last_confirmation_date' => $programme->last_confirmation_date?->format('Y-m-d'),
            'is_registration_open' => $programme->is_registration_open,
            'registration_stage' => $programme->registration_stage,
            'is_read_only' => $isViewer,
            'can_register' => !$isViewer && $programme->is_registration_open,
            'can_modify' => !$isViewer && $programme->is_registration_open,
            'can_accept' => !$isViewer && $programme->is_registration_open,
            'can_reject' => !$isViewer && $programme->is_registration_open,
            'registration_status' => $myRegistration?->status,
            'payment_reference' => $myRegistration?->payment_reference,
            'notes' => $myRegistration?->notes,
            'cancellation_policy' => $programme->cancellation_policy,
            'coordinator' => [
                'name' => $programme->coordinator_name,
                'contact' => $programme->coordinator_contact,
            ],
            'payment' => [
                'is_paid' => (bool) $programme->is_paid,
                'registration_fee' => $programme->registration_fee,
                'fee_type' => $programme->fee_type,
                'instructions' => $programme->payment_instructions,
                'qr_image_url' => $programme->payment_qr_image_url,
                'amount_due' => $myRegistration?->payment_amount,
                'status' => $myRegistration?->payment_status ?? ($programme->is_paid ? 'pending' : 'not_required'),
                'payment_reference' => $myRegistration?->payment_reference,
                'payment_screenshot_url' => $myRegistration?->payment_screenshot_url,
                'payment_remark' => $myRegistration?->payment_remark,
                'payment_verified_at' => $myRegistration?->payment_verified_at?->toIso8601String(),
                'can_update_payment' => !$isViewer
                    && $programme->is_registration_open
                    && (bool) $programme->is_paid
                    && $myRegistration?->status === 'confirmed'
                    && $myRegistration?->payment_status !== 'paid',
            ],
            'banner_image_url' => $programme->banner_image_url,
            'status' => $programme->status,
            'household_members' => $householdMembers,
            'my_registration' => $myRegistration,
        ];
    }

    /**
     * Build the primary member + added family members list with any saved selections.
     */
    private function buildHouseholdMembersForProgramme(
        Customer $primaryCustomer,
        \Illuminate\Support\Collection $familyMembers,
        EventProgramme $programme,
        ?EventProgrammeRegistration $registration
    ): array {
        $savedMembers = $registration?->members ?? collect();
        $savedSelf = $savedMembers->firstWhere('family_member_id', null);
        $savedByFamilyId = $savedMembers->whereNotNull('family_member_id')->keyBy('family_member_id');

        $defaultTransport = $programme->transport_mode === 'mmlp' ? 'mmlp' : 'self';

        $list = [
            [
                'id' => $primaryCustomer->id,
                'customer_id' => $primaryCustomer->id,
                'is_self' => true,
                'family_member_id' => null,
                'name' => $primaryCustomer->name,
                'mobile' => $primaryCustomer->mobile,
                'relationship' => 'Self',
                'person_type' => $savedSelf?->person_type ?? 'adult',
                'image_url' => $primaryCustomer->image_url,
                'attending' => (bool) $savedSelf,
                'breakfast' => (bool) ($savedSelf?->breakfast ?? false),
                'lunch' => (bool) ($savedSelf?->lunch ?? false),
                'snacks' => (bool) ($savedSelf?->snacks ?? false),
                'dinner' => (bool) ($savedSelf?->dinner ?? false),
                'jain_food' => (bool) ($savedSelf?->jain_food ?? false),
                'pre_sunset_meal' => (bool) ($savedSelf?->pre_sunset_meal ?? false),
                'transport_preference' => $savedSelf?->transport_preference ?? $defaultTransport,
                'transport_option_key' => $savedSelf?->transport_option_key ?? $defaultTransport,
            ],
        ];

        foreach ($familyMembers as $fm) {
            $saved = $savedByFamilyId->get($fm->id);
            $defaultType = ($fm->date_of_birth && Carbon::parse($fm->date_of_birth)->age < 18) ? 'child' : 'adult';

            $list[] = [
                'id' => $fm->id,
                'customer_id' => $primaryCustomer->id,
                'is_self' => false,
                'family_member_id' => $fm->id,
                'name' => $fm->name,
                'mobile' => $fm->mobile,
                'relationship' => $fm->relationship ?? 'Family',
                'person_type' => $saved?->person_type ?? $defaultType,
                'image_url' => Customer::resolveMediaUrl($fm->image),
                'attending' => (bool) $saved,
                'breakfast' => (bool) ($saved?->breakfast ?? false),
                'lunch' => (bool) ($saved?->lunch ?? false),
                'snacks' => (bool) ($saved?->snacks ?? false),
                'dinner' => (bool) ($saved?->dinner ?? false),
                'jain_food' => (bool) ($saved?->jain_food ?? false),
                'pre_sunset_meal' => (bool) ($saved?->pre_sunset_meal ?? false),
                'transport_preference' => $saved?->transport_preference ?? $defaultTransport,
                'transport_option_key' => $saved?->transport_option_key ?? $defaultTransport,
            ];
        }

        return $list;
    }

    /**
     * Mark a notification as read (and effectively remove it from the list)
     */
    public function markRead(Request $request, $id)
    {
        $customer = Auth::guard('sanctum')->user();

        $notification = $customer->notifications()->where('id', $id)->first();

        if (!$notification) {
            return response()->json([
                'status' => 'error',
                'message' => 'Notification not found.'
            ], 404);
        }

        $notification->update([
            'is_read' => true,
            'read_at' => now()
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Notification marked as read successfully!'
        ]);
    }

    // /**
    //  * Mark all notifications as read
    //  */
    public function markallreadnotifications(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        $customer->notifications()->update([
            'is_read' => true,
            'read_at' => now()
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'All notifications marked as read successfully!'
        ]);
    }

    // /**
    //  * Get count of unread notifications
    //  */
    // public function unreadNotificationsCount(Request $request)
    // {
    //     $customer = Auth::guard('sanctum')->user();

    //     $count = $customer->notifications()->where('is_read', false)->count();

    //     return response()->json([
    //         'status' => 'success',
    //         'data' => ['count' => $count]
    //     ]);
    // }

    /**
     * Test real-time notification (for testing purposes)
     */
    // 1. Method to save the Token from the phone
    public function updateDeviceToken(Request $request)
    {
        $request->validate(['fcm_token' => 'required|string']);

        $customer = Auth::guard('sanctum')->user();
        $customer->fcm_token = $request->fcm_token;
        $customer->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Device token updated successfully'
        ]);
    }

    // 2. Method to test the Firebase connection
    public function testRealTimeNotification(Request $request, \App\Services\RealTimeNotificationService $realTimeService)
    {
        $customer = Auth::guard('sanctum')->user();

        $result = $realTimeService->sendRealTimeNotification(
            $customer->id,
            'test_real_time',
            'Success! Your Laravel API is now connected to Firebase.'
        );

        return response()->json($result);
    }

    /**
     * Display helpline items from the customer's admin
     */
    public function helpline(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        // Validate that the customer has an admin
        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        // Get helpline items from the same admin
        $helplines = Helpline::where('admin_id', $customer->admin_id)
            ->orderBy('name')
            ->orderBy('heading_name')
            ->get();

        // Group by name
        $grouped = $helplines->groupBy('name')->map(function ($items, $name) {
            return [
                'name' => $name ?: 'No Name',
                'headings' => $items
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'data' => $grouped
        ]);
    }

    /**
     * Get customers with family members who have matrimony set to true
     */
    public function getCustomersWithMatrimony(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.'
            ], 400);
        }

        // Get parameters
        $search = $request->query('search');
        $gender = $request->query('gender'); // New: 'male' or 'female'
        $min_age = $request->query('min_age');
        $max_age = $request->query('max_age');
        $from_dob = $request->query('from_dob');
        $to_dob = $request->query('to_dob');

        // Start Query (primary members only)
        $query = Customer::primaryMembers()->where('admin_id', $customer->admin_id)
            ->whereHas('familyMembers', function ($q) use ($gender, $min_age, $max_age, $from_dob, $to_dob) {
                $q->where('matrimony', true);

                // Gender Filter
                if ($gender) {
                    $q->where('gender', $gender);
                }

                // Age Filter (calculated via DOB)
                if ($min_age) {
                    $q->where('date_of_birth', '<=', now()->subYears($min_age)->format('Y-m-d'));
                }
                if ($max_age) {
                    $q->where('date_of_birth', '>=', now()->subYears($max_age + 1)->addDay()->format('Y-m-d'));
                }

                // DOB Range Filter
                if ($from_dob) {
                    $q->where('date_of_birth', '>=', $from_dob);
                }
                if ($to_dob) {
                    $q->where('date_of_birth', '<=', $to_dob);
                }
            })
            ->with([
                'familyMembers' => function ($q) use ($gender, $min_age, $max_age, $from_dob, $to_dob) {
                    $q->where('matrimony', true);
                    if ($gender)
                        $q->where('gender', $gender);
                    if ($min_age)
                        $q->where('date_of_birth', '<=', now()->subYears($min_age)->format('Y-m-d'));
                    if ($max_age)
                        $q->where('date_of_birth', '>=', now()->subYears($max_age + 1)->addDay()->format('Y-m-d'));
                    if ($from_dob)
                        $q->where('date_of_birth', '>=', $from_dob);
                    if ($to_dob)
                        $q->where('date_of_birth', '<=', $to_dob);
                }
            ]);

        // Apply global search
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('mobile', 'LIKE', "%{$search}%")
                    ->orWhereHas('familyMembers', function ($fm) use ($search) {
                        $fm->where('name', 'LIKE', "%{$search}%");
                    });
            });
        }

        $customers = $query->get();

        // Map results to your flat structure
        $result = [];
        foreach ($customers as $cust) {
            foreach ($cust->familyMembers as $fm) {
                $result[] = [
                    'id' => $cust->id,
                    'name' => $cust->name,
                    'father_name' => $cust->father_name,
                    'date_of_birth' => $cust->date_of_birth,
                    'education' => $cust->education,
                    'mobile' => $cust->mobile,
                    'customer_id' => $cust->id,
                    'family_member_name' => $fm->name,
                    'family_member_gender' => $fm->gender, // Included gender
                    'family_member_relationship' => $fm->relationship,
                    'family_member_education' => $fm->education,
                    'family_member_date_of_birth' => $fm->date_of_birth,
                    'family_member_mobile' => $fm->mobile,
                    'family_member_age' => $fm->date_of_birth ? \Carbon\Carbon::parse($fm->date_of_birth)->age : null,
                    'matrimony' => $fm->matrimony,
                ];
            }
        }

        return response()->json([
            'status' => 'success',
            'data' => $result
        ]);
    }

    /**
     * "Delete" profile by resetting password and revoking all tokens
     */
    public function deleteProfile(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized.'
            ], 401);
        }

        if ($customer->isFamilyViewer()) {
            return $this->familyViewerForbidden('delete or reset the account');
        }

        // Reset password related fields
        $customer->password = null;
        $customer->is_password_set = false;
        $customer->otp = null;
        $customer->otp_expires_at = null;
        $customer->save();

        // Revoke all tokens for the customer
        $customer->tokens()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Your Profile has been deleted successfully.'
        ]);
    }
}
