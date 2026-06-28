<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrackingHeader;
use App\Models\TrackingEvent;
use App\Models\TrackingDocument;
use App\Models\Core\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard.
     */
    public function index(): Response
    {
        // // Get dashboard statistics
        // $stats = $this->getDashboardStats();
        
        // // Get recent activities
        // $recentActivities = $this->getRecentActivities();
        
        // // Get tracking status distribution
        // $statusDistribution = $this->getStatusDistribution();

        return Inertia::render('Admin/Dashboard', [

        ]);
    }

    
}
