<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\GreetingTemplate;
use App\Support\AdminPanel;
use Carbon\Carbon;
use Illuminate\Http\Request;

class GreetingTemplateController extends Controller
{
    private function authorizeTemplate(GreetingTemplate $template): void
    {
        if ((int) $template->admin_id !== (int) AdminPanel::adminId()) {
            abort(403);
        }
    }

    public function index(Request $request)
    {
        $adminId = AdminPanel::adminId();
        $typeFilter = $request->query('type');

        $query = GreetingTemplate::where('admin_id', $adminId)
            ->orderBy('type')
            ->orderByDesc('created_at');

        if (in_array($typeFilter, ['birthday', 'anniversary', 'custom'], true)) {
            $query->where('type', $typeFilter);
        }

        $templates = $query->paginate(15)->withQueryString();

        $today = Carbon::now();
        $allMembers = Customer::primaryMembers()
            ->where('admin_id', $adminId)
            ->select('id', 'name', 'mobile', 'date_of_birth', 'anniversary_date')
            ->get();

        $todayBirthdays = $allMembers->filter(function (Customer $c) use ($today) {
            return $c->date_of_birth && $c->date_of_birth->month === $today->month && $c->date_of_birth->day === $today->day;
        })->values();

        $todayAnniversaries = $allMembers->filter(function (Customer $c) use ($today) {
            return $c->anniversary_date && $c->anniversary_date->month === $today->month && $c->anniversary_date->day === $today->day;
        })->values();

        return view('admin.greeting_templates.index', compact(
            'templates',
            'typeFilter',
            'todayBirthdays',
            'todayAnniversaries'
        ));
    }

    public function create()
    {
        return view('admin.greeting_templates.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:birthday,anniversary,custom',
            'title' => 'required|string|max:150',
            'message' => 'required|string|max:2000',
            'status' => 'required|in:active,inactive',
        ]);

        GreetingTemplate::create([
            'admin_id' => AdminPanel::adminId(),
            'type' => $validated['type'],
            'title' => $validated['title'],
            'message' => $validated['message'],
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('admin.greeting-templates.index')
            ->with('success', 'Wish template created successfully.');
    }

    public function edit(GreetingTemplate $greetingTemplate)
    {
        $this->authorizeTemplate($greetingTemplate);

        return view('admin.greeting_templates.edit', compact('greetingTemplate'));
    }

    public function update(Request $request, GreetingTemplate $greetingTemplate)
    {
        $this->authorizeTemplate($greetingTemplate);

        $validated = $request->validate([
            'type' => 'required|in:birthday,anniversary,custom',
            'title' => 'required|string|max:150',
            'message' => 'required|string|max:2000',
            'status' => 'required|in:active,inactive',
        ]);

        $greetingTemplate->update($validated);

        return redirect()
            ->route('admin.greeting-templates.index')
            ->with('success', 'Wish template updated successfully.');
    }

    public function destroy(GreetingTemplate $greetingTemplate)
    {
        $this->authorizeTemplate($greetingTemplate);

        $greetingTemplate->delete();

        return redirect()
            ->route('admin.greeting-templates.index')
            ->with('success', 'Wish template deleted successfully.');
    }
}
