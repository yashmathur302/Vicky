<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Support\SmartLog;
use App\Models\Category;

class EventController extends Controller
{
    private function syncEventStatuses()
    {
        $now = Carbon::now();

        Event::where('status', 'scheduled')
            ->where('start_at', '<=', $now)
            ->where(function ($query) use ($now) {
                $query->whereNull('end_at')->orWhere('end_at', '>', $now);
            })
            ->update(['status' => 'ongoing']);

        Event::whereIn('status', ['scheduled', 'ongoing'])
            ->whereNotNull('end_at')
            ->where('end_at', '<=', $now)
            ->update(['status' => 'completed']);
    }

    // Events List Page
    public function getList(Request $request)
    {
        $this->syncEventStatuses();

        $query = Event::with(['creator', 'category'])->orderBy('created_at', 'desc');

        // Filters
        if ($request->filled('search_title')) {
            $query->where('title', 'like', $request->search_title . '%');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        $events = $query->paginate(15);
        $categories = Category::where('status', 'active')->get();

        return view('admin.events.list', compact('events', 'categories'));
    }

    // Get Update page
    public function getUpdate(Request $request, $id)
    {

        $this->syncEventStatuses();
        
        $event = Event::findOrFail($id);
        $categories = Category::where('status', 'active')->get();
        $users = User::where('id', $event->user_id)->get();
        
        return view('admin.events.update', compact('event', 'categories', 'users'));
    }

    // Event Update Database Save Karega
    public function postUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'user_id'       => 'required|exists:users,id',
            'title'         => 'required|string|max:255',
            'category_id'   => 'nullable|exists:categories,id',
            'privacy_level' => 'required|in:public,private,friends',
            'location_name' => 'nullable|string|max:255',
            'start_date'    => 'required|date_format:d/m/Y',
            'start_time'    => 'required|date_format:H:i',
            'end_date'      => 'required|date_format:d/m/Y',
            'end_time'      => 'required|required_with:end_date|date_format:H:i',
            'description'   => 'nullable|string',
            'cover_image'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'status'        => 'required|in:scheduled,ongoing,completed,cancelled',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        try {
            DB::beginTransaction();

            $event = Event::findOrFail($id);
            $now = Carbon::now();

            $startAtString = $request->start_date . ' ' . $request->start_time;
            $startAt = Carbon::createFromFormat('d/m/Y H:i', $startAtString);

            // Check if user is changing a past event's time to another past time
            if ($startAt->isPast() && $startAt->format('Y-m-d H:i') != $event->start_at->format('Y-m-d H:i')) {
                return response()->json(['message' => 'New event start time cannot be set in the past.'], 422);
            }

            $endAt = null;
            if ($request->filled('end_date') && $request->filled('end_time')) {
                $endAtString = $request->end_date . ' ' . $request->end_time;
                $endAt = Carbon::createFromFormat('d/m/Y H:i', $endAtString);

                if ($endAt->lessThanOrEqualTo($startAt)) {
                    return response()->json(['message' => 'Event End Time must be strictly after the Start Time.'], 422);
                }
            }

            $assignedStatus = $request->status;
            if ($assignedStatus !== 'cancelled') {
                if ($endAt !== null && $endAt->isPast()) {
                    $assignedStatus = 'completed';
                } elseif ($startAt->isPast() && ($endAt === null || $endAt->isFuture())) {
                    $assignedStatus = 'ongoing';
                } elseif ($startAt->isFuture()) {
                    $assignedStatus = 'scheduled';
                }
            }

            // Update Database
            $event->user_id       = $request->user_id;
            $event->title         = $request->title;
            $event->category_id   = $request->category_id;
            $event->privacy_level = $request->privacy_level;
            $event->status        = $assignedStatus; // Assign auto-corrected status
            $event->location_name = $request->location_name;
            $event->description   = $request->description;
            $event->start_at      = $startAt->format('Y-m-d H:i:s');
            $event->end_at        = $endAt ? $endAt->format('Y-m-d H:i:s') : null;
            
            if ($request->remove_cover_image == 1) {
                $oldFile = public_path("uploads/events/cover/event_cover_" . $event->id . ".webp");
                if (file_exists($oldFile)) {
                    @unlink($oldFile);
                }
                $event->cover_image = null; // Removed image, set DB field to null
            }

            if ($request->hasFile('cover_image')) {
                $coverImgName = 'event_cover_' . $event->id . '.webp';
                
                $oldFile = public_path("uploads/events/cover/" . $coverImgName);
                if (file_exists($oldFile)) {
                    @unlink($oldFile);
                }

                uploadFile('cover_image', 1200, 400, 'events/cover', null, null, $coverImgName);
                $event->cover_image = $coverImgName; 
            }

            $event->save();
            
            DB::commit();

            session()->flash('success', 'Event updated successfully.');
            return response()->json([
                'message' => 'Event updated successfully.',
                'redirect' => route('admin.events.list') 
            ]);

        } catch (\Throwable $th) {
            DB::rollBack();
            SmartLog::throttledError('Event Update Error: ' . $th->getMessage(), [], 60);
            return response()->json(['message' => 'Failed to process your request. Please try again later.'], 500);
        }
    }

    public function destroy(Request $request, $id = null)
    {
        DB::beginTransaction();

        try {
            $event = Event::findOrFail($id);
            // if (!empty($event->cover_image) && $event->cover_image !== 'default.jpg') {
            //     $profilePath = public_path("uploads/events/cover/" . $event->cover_image);
            //     if (file_exists($profilePath)) {
            //         unlink($profilePath);
            //     }
            // }
            $event->delete();
            DB::commit();
            return redirect()->back()->with('success', 'Event deleted successfully.');

        } catch (\Throwable $th) {
            DB::rollBack();
            // Log::error('Event Deletion Failed: ' . $e->getMessage());
            SmartLog::throttledError('Event Deletion Failed: ' . $th->getMessage(), [], 60);
            return redirect()->back()->with('error', 'Failed to delete event. Please try again.');
        }
    }
}