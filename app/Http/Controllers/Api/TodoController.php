<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Todo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TodoController extends Controller
{
    public function index()
    {
        $todos = Todo::latest()->get()->map(function ($todo) {
            $todo->image_url = $todo->image ? asset('storage/' . $todo->image) : null;
            return $todo;
        });

        return response()->json($todos);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            // ubah bagian ini
            'image' => 'nullable',
        ]);

        if ($request->hasFile('image')) {
            // kalau file diupload manual
            $validated['image'] = $request->file('image')->store('todos', 'public');
        }

        // kalau image dikirim sebagai URL string
        if (!$request->hasFile('image') && filter_var($request->image, FILTER_VALIDATE_URL)) {
            $validated['image'] = $request->image;
        }

        $todo = Todo::create($validated);

        $todo->image_url = $todo->image
            ? (str_starts_with($todo->image, 'http')
                ? $todo->image
                : asset('storage/' . $todo->image))
            : null;

        return response()->json([
            'message' => 'Todo created successfully',
            'data' => $todo
        ], 201);
    }

    public function update(Request $request, Todo $todo)
    {
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'is_completed' => 'boolean',
            'image' => 'nullable',
        ]);

        if ($request->hasFile('image')) {
            if ($todo->image && !str_starts_with($todo->image, 'http')) {
                Storage::disk('public')->delete($todo->image);
            }
            $validated['image'] = $request->file('image')->store('todos', 'public');
        } elseif (filter_var($request->image, FILTER_VALIDATE_URL)) {
            $validated['image'] = $request->image;
        }

        $todo->update($validated);

        $todo->image_url = $todo->image
            ? (str_starts_with($todo->image, 'http')
                ? $todo->image
                : asset('storage/' . $todo->image))
            : null;

        return response()->json([
            'message' => 'Todo updated successfully',
            'data' => $todo
        ]);
    }


    public function show(Todo $todo)
    {
        $todo->image_url = $todo->image ? asset('storage/' . $todo->image) : null;
        return response()->json($todo);
    }

    public function destroy(Todo $todo)
    {
        if ($todo->image) {
            Storage::disk('public')->delete($todo->image);
        }

        $todo->delete();
        return response()->json(['message' => 'Todo deleted successfully']);
    }
}
