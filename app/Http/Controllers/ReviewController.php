<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Review;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = Review::with(['reviewer','worker.user','category']);

        if ($s      = $request->search)   $query->where('comment','like',"%{$s}%");
        if ($rating = $request->rating)   $query->where('rating',$rating);
        if ($cat    = $request->category) $query->where('category_id',$cat);
        if ($status = $request->status)   $query->where('status',$status);
        if ($from   = $request->from)     $query->whereDate('created_at','>=',$from);
        if ($to     = $request->to)       $query->whereDate('created_at','<=',$to);

        $reviews    = $query->latest()->paginate(10)->withQueryString();
        $categories = ServiceCategory::where('is_active',true)->get();

        $stats = [
            'avg_rating' => Review::where('status','active')->avg('rating') ?? 0,
            'total'      => Review::count(),
            'reported'   => Review::where('status','reported')->count(),
        ];

        return view('reviews.index', compact('reviews','categories','stats'));
    }

    public function hide(Review $review)
    {
        $review->update(['status' => 'hidden']);
        ActivityLog::log('review.hide', "Ulasan #{$review->id} disembunyikan", [], 'warning');
        return response()->json(['success' => true]);
    }

    public function restore(Review $review)
    {
        $review->update(['status' => 'active']);
        return response()->json(['success' => true]);
    }

    public function destroy(Review $review)
    {
        ActivityLog::log('review.delete', "Ulasan #{$review->id} dihapus", [], 'warning');
        $review->delete();
        return response()->json(['success' => true]);
    }
}
