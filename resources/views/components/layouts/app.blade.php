@props(['title' => 'Launch Sentinel', 'latestScan' => null])

@include('layouts.app', ['title' => $title, 'latestScan' => $latestScan, 'slot' => $slot])
