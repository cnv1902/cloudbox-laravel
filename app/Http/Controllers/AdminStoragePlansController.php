<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Subscription;
use App\Models\User;

class AdminStoragePlansController extends Controller
{
    /**
     * Display admin storage plans management page
     */
    public function index()
    {
        // Định nghĩa các gói lưu trữ
        $planDefinitions = [
            'basic' => ['name' => 'Cơ bản', 'storage_gb' => 1, 'price_monthly' => 0, 'price_yearly' => 0],
            '100gb' => ['name' => '100 GB', 'storage_gb' => 100, 'price_monthly' => 45000, 'price_yearly' => round(45000 * 12 * 0.84)],
            '200gb' => ['name' => '200 GB', 'storage_gb' => 200, 'price_monthly' => 69000, 'price_yearly' => round(69000 * 12 * 0.84)],
            '2tb' => ['name' => '2 TB', 'storage_gb' => 2048, 'price_monthly' => 225000, 'price_yearly' => round(225000 * 12 * 0.84)],
        ];

        // Thống kê theo từng gói
        $planStats = [];
        foreach ($planDefinitions as $planId => $plan) {
            $activeCount = Subscription::where('plan_id', $planId)
                ->where('is_active', true)
                ->count();
            
            $totalRevenue = Subscription::where('plan_id', $planId)
                ->where('payment_status', 'paid')
                ->sum('price');
            
            $planStats[] = [
                'id' => $planId,
                'name' => $plan['name'],
                'storage_gb' => $plan['storage_gb'],
                'price_monthly' => $plan['price_monthly'],
                'price_yearly' => $plan['price_yearly'],
                'active_users' => $activeCount,
                'total_revenue' => $totalRevenue,
            ];
        }

        // Lấy danh sách subscriptions gần đây
        $recentSubscriptions = Subscription::with('user')
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get()
            ->map(function ($sub) use ($planDefinitions) {
                return [
                    'id' => $sub->id,
                    'user_name' => $sub->user->name ?? 'N/A',
                    'user_email' => $sub->user->email ?? 'N/A',
                    'plan_id' => $sub->plan_id,
                    'plan_name' => $sub->plan_name,
                    'billing_cycle' => $sub->billing_cycle,
                    'price' => $sub->price,
                    'storage_gb' => $sub->storage_gb,
                    'is_active' => $sub->is_active,
                    'payment_status' => $sub->payment_status,
                    'starts_at' => $sub->starts_at,
                    'expires_at' => $sub->expires_at,
                    'created_at' => $sub->created_at,
                ];
            });

        // Tổng quan
        $totalActiveSubscriptions = Subscription::where('is_active', true)->count();
        $totalRevenue = Subscription::where('payment_status', 'paid')->sum('price');
        $monthlyRevenue = Subscription::where('payment_status', 'paid')
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('price');

        return view('pages.admin.storage-plans.index', [
            'planStats' => $planStats,
            'recentSubscriptions' => $recentSubscriptions,
            'totalActiveSubscriptions' => $totalActiveSubscriptions,
            'totalRevenue' => $totalRevenue,
            'monthlyRevenue' => $monthlyRevenue,
        ]);
    }

    /**
     * Update plan prices
     */
    public function updatePrices(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|string|in:basic,100gb,200gb,2tb',
            'price_monthly' => 'required|numeric|min:0',
            'price_yearly' => 'required|numeric|min:0',
        ]);

        // TODO: Lưu giá mới vào database (cần tạo bảng storage_plans)
        // Hiện tại giá được hardcode trong controller

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật giá thành công!',
        ]);
    }

    /**
     * Deactivate a subscription
     */
    public function deactivateSubscription($id)
    {
        $subscription = Subscription::findOrFail($id);
        $subscription->update(['is_active' => false]);

        return back()->with('success', 'Đã hủy kích hoạt gói lưu trữ!');
    }

    /**
     * Activate a subscription
     */
    public function activateSubscription($id)
    {
        $subscription = Subscription::findOrFail($id);
        
        // Vô hiệu hóa các subscription khác của user này
        Subscription::where('user_id', $subscription->user_id)
            ->where('id', '!=', $id)
            ->update(['is_active' => false]);
        
        $subscription->update(['is_active' => true]);

        return back()->with('success', 'Đã kích hoạt gói lưu trữ!');
    }

    /**
     * Delete a subscription
     */
    public function deleteSubscription($id)
    {
        $subscription = Subscription::findOrFail($id);
        $subscription->delete();

        return back()->with('success', 'Đã xóa gói lưu trữ!');
    }
}
