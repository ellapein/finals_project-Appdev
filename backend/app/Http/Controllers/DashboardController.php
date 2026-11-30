<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Support\Peer;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $term = Peer::term($request->query('term'));

        $mates = $user->teammates()->get();
        // Only evaluations the student WROTE
        $mine = Evaluation::writtenBy($user)->where('term', $term)->get()->keyBy('evaluatee_id');

        $done = $mates->filter(fn ($m) => $mine->has($m->id))->count();
        $total = $mates->count();

        return view('student.dashboard', [
            'team' => $user->team,
            'mates' => $mates,
            'mine' => $mine,
            'term' => $term,
            'done' => $done,
            'total' => $total,
            'percent' => $total ? (int) round($done / $total * 100) : 0,
        ]);
    }
}
