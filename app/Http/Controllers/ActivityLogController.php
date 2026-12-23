<?php
namespace App\Http\Controllers;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
class ActivityLogController extends Controller {
    public function index(Request $request) {
        $q = trim((string) $request->query('q'));
        $type = $request->query('type');
        $logs = ActivityLog::with('user')
            ->when($type, fn($query)=>$query->where('type',$type))
            ->when($q, fn($query)=>$query->where('description','like',"%$q%"))
            ->latest('id')->paginate(20)->withQueryString();
        return view('activity-logs.index', compact('logs','q','type'));
    }
}
