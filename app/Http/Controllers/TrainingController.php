<?php

namespace App\Http\Controllers;

use App\Models\Training;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TrainingController extends Controller
{
    /**
     * Display a listing of trainings.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', Rule::in(['akan-datang', 'saya'])],
            'category' => ['nullable', Rule::in(['Gratis', 'Premium'])],
        ]);
        $keyword = isset($validated['q']) ? trim($validated['q']) : null;
        $tab = $validated['tab'] ?? 'akan-datang';
        $category = $validated['category'] ?? null;
        $activeSubscription = $request->user()->activeSubscription();

        $query = Training::query()
            ->withCount('enrollments')
            ->withExists(['enrollments as is_enrolled' => fn ($query) => $query->where('user_id', $request->user()->id)])
            ->when($keyword !== null && $keyword !== '', function ($query) use ($keyword) {
                $query->where(fn ($query) => $query->where('title', 'like', '%'.$keyword.'%')
                    ->orWhere('description', 'like', '%'.$keyword.'%')
                    ->orWhere('mentor_name', 'like', '%'.$keyword.'%'));
            })
            ->when($category, fn ($query, $category) => $query->where('category', $category));

        if ($tab === 'saya') {
            $query->published()
                ->whereHas('enrollments', fn ($query) => $query->where('user_id', $request->user()->id))
                ->orderByDesc('schedule_date')
                ->orderByDesc('start_time');
        } else {
            $query->akanDatang()
                ->orderBy('schedule_date')
                ->orderBy('start_time');
        }

        $trainings = $query->paginate(8)->withQueryString();
        $remainingPremiumEnrollments = $activeSubscription?->remainingPremiumEnrollments();

        return view('trainings.index', compact('trainings', 'keyword', 'tab', 'category', 'activeSubscription', 'remainingPremiumEnrollments'));
    }

    /**
     * Display the specified training.
     */
    public function show(Training $training): View
    {
        abort_unless($training->status === 'terbit', 404);

        $user = request()->user();
        $activeSubscription = $user->activeSubscription();
        $hasActiveSubscription = $activeSubscription !== null;
        $isEnrolled = $user->trainingEnrollments()->where('training_id', $training->id)->exists();
        $startAt = $training->startAt();
        $endAt = $training->endAt();
        $canJoin = $isEnrolled && $startAt && $endAt
            && now()->between($startAt->copy()->subMinutes(30), $endAt)
            && ($training->category !== 'Premium' || ($activeSubscription?->isActiveDuringTraining($training) ?? false));
        $isFinished = $endAt && now()->gt($endAt);
        $isFull = $training->isFull();

        return view('trainings.show', compact('training', 'activeSubscription', 'hasActiveSubscription', 'isEnrolled', 'startAt', 'endAt', 'canJoin', 'isFinished', 'isFull'));
    }
}
