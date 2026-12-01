<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Section;
use App\Models\Lesson;
use App\Models\User;
use App\Models\Certificate;
use App\Notifications\NewCourseNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class CourseController extends Controller
{
    public function index()
    {
        \App\Support\DatabaseSchemaRepair::repairInstructorCourseLinks();
        $query = Course::with(['instructorProfile', 'instructor'])
            ->withCount(['students', 'sections', 'lessons', 'quizzes', 'certificates'])
            ->latest();
        if (auth()->user()->role === 'instructor' && !auth()->user()->isAdmin()) {
            $query->where('instructor_id', auth()->id());
        }
        $courses = $query->get();
        $instructors = \App\Models\User::whereIn('role', ['admin', 'instructor'])->with('instructorProfile')->orderBy('name')->get();
        return view('admin.courses.index', compact('courses', 'instructors'));
    }

    public function store(Request $request)
    {
        if ($request->filled('instructor_id') && !\App\Models\User::where('id', $request->input('instructor_id'))->exists()) {
            if ($inst = \App\Models\Instructor::find($request->input('instructor_id'))) {
                $inst->save();
                $request->merge(['instructor_id' => $inst->user_id]);
            }
        }

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'short_description' => 'nullable|string',
            'is_published' => 'boolean',
            'duration' => 'nullable|string|max:100',
            'start_date' => 'nullable|date',
            'venue' => 'nullable|string|max:255',
            'target_audience' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
            'cover_image' => 'nullable|image|max:10240',
            'cover_image_base64' => 'nullable|string',
            'level' => 'nullable|string|max:100',
            'category' => 'nullable|string|max:100',
            'instructor_id' => 'nullable|exists:users,id',
            'certificate_enabled' => 'nullable|boolean',
            'batch' => 'nullable|string|max:100',
            'show_batch' => 'nullable|boolean',
            'enrollment_fields' => 'nullable',
            'enrollment_fields_json' => 'nullable|string',
            'enrollment_template' => 'nullable|string',
            'counselor_phone' => 'nullable|string|max:50',
            'whatsapp_message' => 'nullable|string|max:1000',
            'registration_status' => 'nullable|in:open,auto,closed',
        ]);
        
        $data['is_published'] = $request->has('is_published');
        $data['registration_status'] = $request->input('registration_status', 'open') ?: 'open';
        $data['certificate_enabled'] = $request->boolean('certificate_enabled');
        $data['show_batch'] = $request->boolean('show_batch');
        $data['batch'] = $request->input('batch');
        $data['price'] = $data['price'] ?? 0.00;

        // Process dynamic enrollment form fields if provided
        $data['enrollment_fields'] = $this->parseEnrollmentFields($request);

        if (auth()->user()->role === 'instructor') {
            $data['instructor_id'] = auth()->id();
        }

        @mkdir(public_path('uploads/course_covers'), 0775, true);
        @mkdir(public_path('storage/course_covers'), 0775, true);

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('course_covers', 'public');
            try {
                if (is_dir(public_path('storage/course_covers')) && file_exists(public_path('uploads/' . $data['cover_image']))) {
                    @copy(public_path('uploads/' . $data['cover_image']), public_path('storage/' . $data['cover_image']));
                }
            } catch (\Throwable $e) {}
        } elseif ($request->filled('cover_image_base64')) {
            $base64 = $request->input('cover_image_base64');
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $type)) {
                $base64 = substr($base64, strpos($base64, ',') + 1);
                $type = strtolower($type[1]);
                $decoded = base64_decode($base64);
                if ($decoded !== false) {
                    $filename = 'course_' . time() . '_' . uniqid() . '.' . $type;
                    Storage::disk('public')->put('course_covers/' . $filename, $decoded);
                    if (is_dir(public_path('storage/course_covers'))) {
                        @file_put_contents(public_path('storage/course_covers/' . $filename), $decoded);
                    }
                    $data['cover_image'] = 'course_covers/' . $filename;
                }
            }
        }
        unset($data['cover_image_base64']);

        $course = Course::create($data);

        if ($course->is_published) {
            try {
                $users = User::all()->filter(function ($u) {
                    $prefs = is_array($u->notification_preferences) ? $u->notification_preferences : null;
                    return $prefs === null || ($prefs['new_courses'] ?? true) === true;
                });
                if ($users->isNotEmpty()) {
                    Notification::send($users, new NewCourseNotification($course));
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Course publish notification skipped: ' . $e->getMessage());
            }
        }

        if ($request->boolean('open_workspace')) {
            return redirect()->route('admin.courses.show', $course)->with('success', 'Course created! You can now customize any module below.');
        }

        return back()->with('success', 'Course created successfully');
    }

    public function show(Course $course)
    {
        if (!auth()->user()->isAdmin() && auth()->user()->role === 'instructor' && $course->instructor_id && $course->instructor_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        \App\Support\DatabaseSchemaRepair::repairInstructorCourseLinks();
        $course->load([
            'instructorProfile',
            'instructor',
            'sections.lessons',
            'quizzes.questions',
            'materials',
            'students',
            'payments.user',
            'payments.paymentMethod',
            'certificates'
        ]);
        $instructors = \App\Models\User::whereIn('role', ['admin', 'instructor'])->with('instructorProfile')->orderBy('name')->get();
        return view('admin.courses.show', compact('course', 'instructors'));
    }

    public function storeSection(Request $request, Course $course)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'order' => 'integer'
        ]);

        $course->sections()->create($data);
        return back()->with('success', 'Section created successfully');
    }

    /**
     * 1-Click Starter Modules Generator for empty courses (e.g., Course #18).
     */
    public function quickStarterModules(Request $request, Course $course)
    {
        $existingCount = $course->sections()->count();

        $mod1 = $course->sections()->create([
            'title' => 'Module ' . ($existingCount + 1) . ': Fundamentals & Core Framework',
            'order' => $existingCount + 1,
        ]);
        $mod1->lessons()->create([
            'title' => 'Program Orientation & Key Terminologies',
            'content' => 'Welcome to ' . $course->title . '. Review the course roadmap, live session schedule, and downloadable resource sheets.',
            'order' => 1,
        ]);

        $mod2 = $course->sections()->create([
            'title' => 'Module ' . ($existingCount + 2) . ': Practical Case Studies & Live Workshop',
            'order' => $existingCount + 2,
        ]);
        $mod2->lessons()->create([
            'title' => 'Executing Real-World Case Studies',
            'content' => 'Hands-on industry documentation, practical templates, and live problem-solving exercises.',
            'order' => 1,
        ]);

        return back()->with('success', '2 Starter Modules and initial lessons created! You can now edit titles or attach Live Class / Video links.');
    }

    /**
     * 1-Click Live Class Creator (Zoom / Jitsi Meet / Google Meet).
     * Automatically creates Module 1 if the course currently has 0 modules.
     */
    public function quickLiveClass(Request $request, Course $course)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'video_url' => 'required|url|max:1000',
            'content' => 'nullable|string',
            'section_id' => 'nullable|integer',
        ]);

        $section = null;
        if (!empty($data['section_id'])) {
            $section = $course->sections()->where('id', $data['section_id'])->first();
        }
        if (!$section) {
            $section = $course->sections()->orderBy('order')->first();
        }
        if (!$section) {
            $section = $course->sections()->create([
                'title' => 'Module 1: Live Classroom & Interactive Sessions',
                'order' => 1,
            ]);
        }

        $nextOrder = ((int) $section->lessons()->max('order')) + 1;

        $lesson = $section->lessons()->create([
            'title' => $data['title'],
            'video_url' => $data['video_url'],
            'content' => $data['content'] ?? 'Join the live interactive session directly from your web classroom or click the fallback app button if on mobile.',
            'order' => $nextOrder,
        ]);

        return back()->with('success', "Live Class \"{$lesson->title}\" added under {$section->title}!");
    }

    public function storeLesson(Request $request, Course $course, Section $section)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'video_url' => 'nullable|url',
            'content' => 'nullable|string',
            'order' => 'integer'
        ]);

        $section->lessons()->create($data);
        return back()->with('success', 'Lesson created successfully');
    }

    public function storeMaterial(Request $request, Course $course)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:pdf,link,zip',
            'external_link' => 'nullable|url|required_if:type,link',
            'file_path' => 'nullable|file|mimes:pdf,zip|max:10240|required_unless:type,link'
        ]);

        if ($request->hasFile('file_path')) {
            $data['file_path'] = $request->file('file_path')->store('materials', 'public');
        }

        $course->materials()->create($data);
        return back()->with('success', 'Material added successfully!');
    }

    public function update(Request $request, Course $course)
    {
        if (!auth()->user()->isAdmin() && auth()->user()->role === 'instructor' && $course->instructor_id && $course->instructor_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        if ($request->filled('instructor_id') && !\App\Models\User::where('id', $request->input('instructor_id'))->exists()) {
            if ($inst = \App\Models\Instructor::find($request->input('instructor_id'))) {
                $inst->save();
                $request->merge(['instructor_id' => $inst->user_id]);
            }
        }

        // Non-destructive partial-patch validation: only validate fields actually present in the request
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'short_description' => 'sometimes|nullable|string',
            'is_published' => 'sometimes|nullable|boolean',
            'duration' => 'sometimes|nullable|string|max:100',
            'start_date' => 'sometimes|nullable|date',
            'venue' => 'sometimes|nullable|string|max:255',
            'target_audience' => 'sometimes|nullable|string',
            'price' => 'sometimes|nullable|numeric|min:0',
            'cover_image' => 'sometimes|nullable|image|max:10240',
            'cover_image_base64' => 'sometimes|nullable|string',
            'remove_cover_image' => 'sometimes|nullable|boolean',
            'level' => 'sometimes|nullable|string|max:100',
            'category' => 'sometimes|nullable|string|max:100',
            'instructor_id' => 'sometimes|nullable|exists:users,id',
            'certificate_enabled' => 'sometimes|nullable|boolean',
            'batch' => 'sometimes|nullable|string|max:100',
            'show_batch' => 'sometimes|nullable|boolean',
            'enrollment_fields' => 'sometimes|nullable',
            'enrollment_fields_json' => 'sometimes|nullable|string',
            'enrollment_template' => 'sometimes|nullable|string',
            'counselor_phone' => 'sometimes|nullable|string|max:50',
            'whatsapp_message' => 'sometimes|nullable|string|max:1000',
            'registration_status' => 'sometimes|nullable|in:open,auto,closed',
        ]);

        $data = [];
        $scalarFields = [
            'title', 'description', 'short_description', 'duration', 'start_date',
            'venue', 'target_audience', 'level', 'category', 'batch',
            'counselor_phone', 'whatsapp_message', 'registration_status',
        ];

        foreach ($scalarFields as $field) {
            if ($request->exists($field)) {
                $data[$field] = $validated[$field] ?? null;
            }
        }

        if ($request->exists('price')) {
            $data['price'] = $validated['price'] !== null && $validated['price'] !== '' ? (float) $validated['price'] : 0.00;
        }

        if ($request->has('is_published')) {
            $data['is_published'] = $request->boolean('is_published');
        }
        if ($request->has('certificate_enabled')) {
            $data['certificate_enabled'] = $request->boolean('certificate_enabled');
        }
        if ($request->has('show_batch')) {
            $data['show_batch'] = $request->boolean('show_batch');
        }

        if ($request->exists('instructor_id') && auth()->user()->isAdmin()) {
            $data['instructor_id'] = $validated['instructor_id'] ?: null;
        } elseif (auth()->user()->role === 'instructor' && !auth()->user()->isAdmin()) {
            $data['instructor_id'] = auth()->id();
        }

        // Only update enrollment_fields if explicitly requested and non-empty
        if ($request->has('enrollment_fields') || $request->filled('enrollment_fields_json') || $request->filled('enrollment_template')) {
            $parsedFields = $this->parseEnrollmentFields($request);
            if ($parsedFields !== null) {
                $data['enrollment_fields'] = $parsedFields;
            }
        }

        @mkdir(public_path('uploads/course_covers'), 0775, true);
        @mkdir(public_path('storage/course_covers'), 0775, true);

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('course_covers', 'public');
            try {
                if (is_dir(public_path('storage/course_covers')) && file_exists(public_path('uploads/' . $data['cover_image']))) {
                    @copy(public_path('uploads/' . $data['cover_image']), public_path('storage/' . $data['cover_image']));
                }
            } catch (\Throwable $e) {}
        } elseif ($request->filled('cover_image_base64')) {
            $base64 = $request->input('cover_image_base64');
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $type)) {
                $base64 = substr($base64, strpos($base64, ',') + 1);
                $type = strtolower($type[1]);
                $decoded = base64_decode($base64);
                if ($decoded !== false) {
                    $filename = 'course_' . time() . '_' . uniqid() . '.' . $type;
                    Storage::disk('public')->put('course_covers/' . $filename, $decoded);
                    if (is_dir(public_path('storage/course_covers'))) {
                        @file_put_contents(public_path('storage/course_covers/' . $filename), $decoded);
                    }
                    $data['cover_image'] = 'course_covers/' . $filename;
                }
            }
        } elseif ($request->boolean('remove_cover_image')) {
            $data['cover_image'] = null;
        }

        $wasPublished = $course->is_published;

        if (!empty($data)) {
            $course->update($data);
        }

        if (!$wasPublished && $course->is_published) {
            try {
                $users = User::all()->filter(function ($u) {
                    $prefs = is_array($u->notification_preferences) ? $u->notification_preferences : null;
                    return $prefs === null || ($prefs['new_courses'] ?? true) === true;
                });
                if ($users->isNotEmpty()) {
                    Notification::send($users, new NewCourseNotification($course));
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Course update notification skipped: ' . $e->getMessage());
            }
        }

        $sectionLabel = $request->input('_section_label');
        $successMessage = $sectionLabel
            ? "{$sectionLabel} saved successfully."
            : 'Course updated successfully';

        if ($request->wantsJson() || $request->ajax()) {
            $fresh = $course->fresh(['instructorProfile', 'instructor']);
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'course' => [
                    'id' => $fresh->id,
                    'title' => $fresh->title,
                    'price' => $fresh->price,
                    'formatted_price' => $fresh->formatted_price,
                    'is_published' => (bool) $fresh->is_published,
                    'certificate_enabled' => (bool) $fresh->certificate_enabled,
                    'venue' => $fresh->venue,
                    'attendance_mode' => $fresh->attendance_mode,
                    'batch' => $fresh->batch,
                    'show_batch' => (bool) $fresh->show_batch,
                    'cover_image_url' => $fresh->cover_image_url,
                    'instructor_name' => $fresh->instructor_name,
                    'instructor_avatar_url' => $fresh->instructor_avatar_url,
                    'effective_counselor_phone' => $fresh->effective_counselor_phone,
                ],
            ]);
        }

        return back()->with('success', $successMessage);
    }

    public function destroy(Course $course)
    {
        if (!auth()->user()->isAdmin() && auth()->user()->role === 'instructor' && $course->instructor_id && $course->instructor_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        $course->delete();
        return redirect()->route('admin.courses')->with('success', 'Course deleted successfully');
    }

    public function updateSection(Request $request, Course $course, Section $section)
    {
        abort_if((int) $section->course_id !== (int) $course->id, 404);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'order' => 'integer'
        ]);

        $section->update($data);
        return back()->with('success', 'Section updated successfully');
    }

    public function destroySection(Course $course, Section $section)
    {
        abort_if((int) $section->course_id !== (int) $course->id, 404);
        $section->delete();
        return back()->with('success', 'Section deleted successfully');
    }

    public function updateLesson(Request $request, Course $course, Section $section, Lesson $lesson)
    {
        abort_if((int) $section->course_id !== (int) $course->id || (int) $lesson->section_id !== (int) $section->id, 404);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'video_url' => 'nullable|url',
            'content' => 'nullable|string',
            'order' => 'integer'
        ]);

        $lesson->update($data);
        return back()->with('success', 'Lesson updated successfully');
    }

    public function destroyLesson(Course $course, Section $section, Lesson $lesson)
    {
        abort_if((int) $section->course_id !== (int) $course->id || (int) $lesson->section_id !== (int) $section->id, 404);
        $lesson->delete();
        return back()->with('success', 'Lesson deleted successfully');
    }

    public function destroyMaterial(Course $course, \App\Models\Material $material)
    {
        abort_if((int) $material->course_id !== (int) $course->id, 404);
        $material->delete();
        return back()->with('success', 'Material deleted successfully');
    }

    public function issueCertificate(Course $course, User $student)
    {
        $certificate = Certificate::generateFor($student, $course);
        $delivery = \App\Notifications\CertificateIssuedNotification::sendSafely($student, $certificate, true);

        $emailNote = $delivery['mail'] ? ' (In-app + Email sent)' : ' (In-app notification sent)';
        return back()->with('success', "Official digital certificate issued for {$student->name}.{$emailNote}");
    }

    public function issueAllCertificates(Course $course)
    {
        $enrolledStudents = $course->students()->get();
        $paidUserIds = \App\Models\Payment::where('course_id', $course->id)
            ->where('status', 'verified')
            ->pluck('user_id');
        $paidStudents = $paidUserIds->isNotEmpty()
            ? User::whereIn('id', $paidUserIds)->get()
            : collect();

        $students = $enrolledStudents->merge($paidStudents)->unique('id')->values();
        if ($students->isEmpty()) {
            return back()->with('error', 'No enrolled or verified students found for this course.');
        }

        $course->update(['certificate_enabled' => true]);
        $issuedCount = 0;
        $emailedCount = 0;

        foreach ($students as $student) {
            $certificate = Certificate::generateFor($student, $course);
            $delivery = \App\Notifications\CertificateIssuedNotification::sendSafely($student, $certificate, true);
            $issuedCount++;
            if ($delivery['mail']) {
                $emailedCount++;
            }
        }

        return back()->with('success', "Issued & notified {$issuedCount} student(s) for \"{$course->title}\" ({$emailedCount} email(s) dispatched).");
    }

    public function revokeCertificate(Course $course, User $student)
    {
        Certificate::where('user_id', $student->id)->where('course_id', $course->id)->delete();
        return back()->with('success', "Certificate revoked for {$student->name}.");
    }

    /**
     * Dedicated action to update course dynamic enrollment form fields and presets.
     */
    public function updateEnrollmentForm(Request $request, Course $course)
    {
        if (!auth()->user()->isAdmin() && auth()->user()->role === 'instructor' && $course->instructor_id && $course->instructor_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        $fields = $this->parseEnrollmentFields($request);
        $course->update([
            'enrollment_fields' => $fields
        ]);

        // Optionally apply this registration form configuration to all courses
        $appliedCount = 1;
        if ($request->boolean('apply_to_all_courses') && auth()->user()->isAdmin()) {
            $appliedCount = Course::query()->update([
                'enrollment_fields' => json_encode($fields),
            ]);
        }

        $msg = $appliedCount > 1
            ? "Registration form saved and applied across all {$appliedCount} courses!"
            : 'Course registration form updated successfully.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'fields' => $course->fresh()->effective_enrollment_fields
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Export all course registrations & custom form responses as a CSV file.
     */
    public function exportRegistrations(Course $course)
    {
        if (!auth()->user()->isAdmin() && auth()->user()->role === 'instructor' && $course->instructor_id && $course->instructor_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        $course->load(['payments.user', 'payments.paymentMethod', 'students']);
        $configuredFields = $course->effective_enrollment_fields;
        $customFieldMap = [];
        foreach ($configuredFields as $f) {
            $fName = $f['name'] ?? '';
            if ($fName && !in_array($fName, ['name', 'phone', 'email', 'training_mode'])) {
                $customFieldMap[$fName] = $f['label'] ?? ucfirst(str_replace('_', ' ', $fName));
            }
        }

        // Also discover any custom keys already stored in payments form_data
        foreach ($course->payments as $p) {
            if (is_array($p->form_data)) {
                foreach ($p->form_data as $k => $v) {
                    if (!in_array($k, ['name', 'phone', 'email', 'training_mode']) && !isset($customFieldMap[$k])) {
                        $customFieldMap[$k] = ucfirst(str_replace('_', ' ', $k));
                    }
                }
            }
        }

        $headers = array_merge(
            ['Student Name', 'Phone Number', 'Email Address', 'Attendance Mode', 'Payment Status', 'Amount (BDT)', 'Transaction ID', 'Registered At'],
            array_values($customFieldMap)
        );

        $rows = [];
        $seenUserIds = [];

        foreach ($course->payments as $payment) {
            $u = $payment->user;
            if ($u) {
                $seenUserIds[$u->id] = true;
            }
            $fd = is_array($payment->form_data) ? $payment->form_data : [];
            $row = [
                $fd['name'] ?? ($u->name ?? 'N/A'),
                $fd['phone'] ?? ($u->phone ?? $payment->sender_number ?? 'N/A'),
                $fd['email'] ?? ($u->email ?? 'N/A'),
                ($fd['training_mode'] ?? 'online_zoom') === 'in_person' ? 'Executive Campus' : 'Live Online (Zoom)',
                strtoupper($payment->status ?? 'pending'),
                number_format((float) $payment->amount, 2, '.', ''),
                $payment->transaction_id ?? 'FREE',
                $payment->created_at ? $payment->created_at->format('Y-m-d H:i') : '',
            ];
            foreach (array_keys($customFieldMap) as $cKey) {
                $val = $fd[$cKey] ?? '';
                $row[] = is_array($val) ? implode(', ', $val) : (string) $val;
            }
            $rows[] = $row;
        }

        // Include any directly enrolled students who don't have a payment row
        foreach ($course->students as $student) {
            if (isset($seenUserIds[$student->id])) {
                continue;
            }
            $row = [
                $student->name,
                $student->phone ?? 'N/A',
                $student->email,
                $course->isOnlineOnly() ? 'Live Online (Zoom)' : 'Enrolled',
                'ENROLLED',
                '0.00',
                'DIRECT / FREE',
                $student->pivot && $student->pivot->created_at ? $student->pivot->created_at->format('Y-m-d H:i') : '',
            ];
            foreach (array_keys($customFieldMap) as $cKey) {
                $row[] = '';
            }
            $rows[] = $row;
        }

        $filename = 'registrations-course-' . $course->id . '-' . date('Y-m-d') . '.csv';

        $callback = function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $r) {
                fputcsv($out, $r);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Parse and sanitize dynamic registration/enrollment form fields from request.
     */
    protected function parseEnrollmentFields(Request $request): ?array
    {
        $rawFields = null;

        if ($request->filled('enrollment_template')) {
            $tplKey = $request->input('enrollment_template');
            $templates = Course::getBuiltinTemplates();
            if (isset($templates[$tplKey])) {
                $rawFields = $templates[$tplKey]['fields'];
            }
        }

        if ($request->filled('enrollment_fields_json')) {
            $decoded = json_decode($request->input('enrollment_fields_json'), true);
            if (is_array($decoded)) {
                $rawFields = $decoded;
            }
        } elseif ($request->has('enrollment_fields')) {
            $input = $request->input('enrollment_fields');
            if (is_string($input)) {
                $decoded = json_decode($input, true);
                if (is_array($decoded)) {
                    $rawFields = $decoded;
                }
            } elseif (is_array($input)) {
                $rawFields = $input;
            }
        }

        if ($rawFields === null) {
            return null;
        }

        $allowedTypes = ['text', 'email', 'tel', 'select', 'radio', 'checkbox', 'textarea', 'number', 'date', 'url'];
        $sanitized = [];

        foreach ($rawFields as $field) {
            if (!is_array($field)) continue;
            $name = trim($field['name'] ?? '');
            if ($name === '') continue;

            $name = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', $name));
            $label = trim($field['label'] ?? ucfirst(str_replace('_', ' ', $name)));
            $type = in_array($field['type'] ?? '', $allowedTypes, true)
                ? $field['type']
                : 'text';

            $options = $field['options'] ?? null;
            if (is_string($options)) {
                $parts = array_values(array_filter(array_map('trim', preg_split('/[,;\r\n]+/', $options) ?: [])));
                $options = !empty($parts) ? $parts : null;
            } elseif (is_array($options)) {
                // Keep associative options for system training_mode, or clean string values for custom select/radio
                if ($name !== 'training_mode') {
                    $options = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $options), fn ($v) => $v !== ''));
                }
            }

            $sanitized[] = [
                'name' => $name,
                'label' => $label,
                'type' => $type,
                'is_required' => !empty($field['is_required']),
                'is_enabled' => isset($field['is_enabled']) ? !empty($field['is_enabled']) : true,
                'is_system' => !empty($field['is_system']) || in_array($name, ['name', 'phone', 'email', 'training_mode'], true),
                'placeholder' => trim($field['placeholder'] ?? ''),
                'options' => $options,
            ];
        }

        return $sanitized;
    }
}

