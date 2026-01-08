<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $qTitle = $request->query('title');
        $qIsbn  = $request->query('isbn');

        $query = Book::with('authors');

        if ($qTitle) {
            $query->where('title', 'like', '%' . $qTitle . '%');
        }
        if ($qIsbn) {
            $query->where('isbn', 'like', '%' . $qIsbn . '%');
        }

        return $query->orderBy('title')->get();
    }

    public function store(Request $request)
    {
        $request->merge([
            'isbn' => preg_replace('/\D+/', '', (string) $request->input('isbn'))
        ]);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'pages' => 'nullable|integer|min:1',
            'isbn' => ['required', 'regex:/^(\d{10}|\d{13})$/', 'unique:books,isbn'],
            'short_description' => 'nullable|string',

            'authors' => 'required|array|min:1',
            'authors.*.name' => 'required|string|max:255',
            'authors.*.surname' => 'required|string|max:255',
        ]);

        $book = Book::create([
            'title' => $data['title'],
            'pages' => $data['pages'] ?? null,
            'isbn' => $data['isbn'],
            'short_description' => $data['short_description'] ?? null,
        ]);

        $authorIds = [];
        foreach ($data['authors'] as $a) {
            $author = Author::firstOrCreate([
                'name' => $a['name'],
                'surname' => $a['surname'],
            ]);
            $authorIds[] = $author->id;
        }

        $book->authors()->attach($authorIds);

        return $book->load('authors');
    }

    public function show(Book $book)
    {
        return $book->load('authors');
    }

    public function update(Request $request, Book $book)
    {
        $request->merge([
            'isbn' => preg_replace('/\D+/', '', (string) $request->input('isbn'))
        ]);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'pages' => 'nullable|integer|min:1',
            'isbn' => ['required', 'regex:/^(\d{10}|\d{13})$/', 'unique:books,isbn' . $book->id],
            'short_description' => 'nullable|string',

            'authors' => 'required|array|min:1',
            'authors.*.name' => 'required|string|max:255',
            'authors.*.surname' => 'required|string|max:255',
        ]);

        $book->update([
            'title' => $data['title'],
            'pages' => $data['pages'] ?? null,
            'isbn' => $data['isbn'],
            'short_description' => $data['short_description'] ?? null,
        ]);

        $authorIds = [];
        foreach ($data['authors'] as $a) {
            $author = Author::firstOrCreate([
                'name' => $a['name'],
                'surname' => $a['surname'],
            ]);
            $authorIds[] = $author->id;
        }

        $book->authors()->sync($authorIds);

        return $book->load('authors');
    }

    public function destroy(Book $book)
    {
        $book->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
