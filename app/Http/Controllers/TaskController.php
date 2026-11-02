<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TaskController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Tasks', [
            'tasks' => Task::latest()->get()
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|string|in:todo,in_progress,review,for_follow_up,completed',
            'priority' => 'required|string|in:low,medium,high',
            'privacy' => 'required|string|in:public,private,team',
            'task_type' => 'required|string|in:daily,weekly,monthly',
            'assigned_to' => 'nullable|string|max:255',
            'due_date' => 'nullable|date',
        ]);

        if ($validated['status'] === 'completed') {
            $validated['completed_at'] = now();
        }

        Task::create($validated);

        return redirect()->back()->with('success', 'Task created successfully.');
    }

    public function update(Request $request, Task $task)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|string|in:todo,in_progress,review,for_follow_up,completed',
            'priority' => 'required|string|in:low,medium,high',
            'privacy' => 'required|string|in:public,private,team',
            'task_type' => 'required|string|in:daily,weekly,monthly',
            'assigned_to' => 'nullable|string|max:255',
            'due_date' => 'nullable|date',
        ]);

        // Handle completed_at timestamp tracking
        if ($validated['status'] === 'completed' && $task->status !== 'completed') {
            $validated['completed_at'] = now();
        } elseif ($validated['status'] !== 'completed') {
            $validated['completed_at'] = null;
        }

        $task->update($validated);

        return redirect()->back()->with('success', 'Task updated successfully.');
    }

    public function destroy(Task $task)
    {
        $task->delete();

        return redirect()->back()->with('success', 'Task deleted successfully.');
    }
}