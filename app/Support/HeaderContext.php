<?php

namespace App\Support;

use Illuminate\Http\Request;

class HeaderContext
{
    public function fromRequest(Request $request): array
    {
        $route = $request->route();
        $name = $route?->getName();

        $context = [
            'title' => null,
            'breadcrumbs' => [],
        ];

        if ($name === 'projects.index') {
            $context['title'] = 'Projects';
        }

        if ($name === 'clients.index') {
            $context['title'] = 'Clients';
        }

        if ($name === 'dashboard') {
            $context['title'] = 'Dashboard';
        }

        if ($name === 'tasks.inbox') {
            $context['title'] = 'Inbox';
        }

        if ($name === 'tasks.today') {
            $context['title'] = 'Today';
        }

        if ($name === 'tasks.all' || $name === 'tasks.create') {
            $context['title'] = 'All Tasks';
        }

        if ($name === 'tasks.upcoming') {
            $context['title'] = 'Upcoming';
        }

        if ($name === 'tasks.completed') {
            $context['title'] = 'Completed';
        }

        if ($name === 'tasks.byProject') {
            $context['title'] = 'By Project';
        }

        if ($name === 'activities.index') {
            $context['title'] = 'Activity Timeline';
        }

        if ($name === 'reports.financials.monthly') {
            $context['title'] = 'Monthly Financials';
        }

        if ($name === 'reports.financials.outstanding') {
            $context['title'] = 'Outstanding Balances';
        }

        if ($name === 'settings.account') {
            $context['title'] = 'Account Settings';
        }

        if ($name === 'clients.create') {
            $context['title'] = 'Create Client';
        }

        if ($name === 'clients.edit') {
            $context['title'] = 'Edit Client';
        }

        if ($name === 'projects.create') {
            $context['title'] = 'Create Project';
        }

        if ($name === 'projects.edit') {
            $context['title'] = 'Edit Project';
        }

        if ($name === 'invoices.index') {
            $context['title'] = 'Invoices';
        }

        if ($name === 'invoices.create') {
            $context['title'] = 'Create Invoice';
        }

        if ($name === 'projects.show') {
            $project = $route?->parameter('project');
            $label = $this->projectLabel($project);
            $context['breadcrumbs'] = [
                ['label' => 'Projects', 'url' => route('projects.index')],
                ['label' => $label],
            ];
        }

        if ($name === 'clients.show') {
            $client = $route?->parameter('client');
            $label = $this->clientLabel($client);
            $context['breadcrumbs'] = [
                ['label' => 'Clients', 'url' => route('clients.index')],
                ['label' => $label],
            ];
        }

        if ($name === 'invoices.show') {
            $invoice = $route?->parameter('invoice');
            $label = $invoice?->number ?: 'Invoice';
            $context['breadcrumbs'] = [
                ['label' => 'Invoices', 'url' => route('invoices.index')],
                ['label' => $label],
            ];
        }

        return $context;
    }

    protected function projectLabel($project): string
    {
        if (! $project) {
            return 'Project';
        }

        return $project->code ?: ($project->name ?: 'Project #' . $project->id);
    }

    protected function clientLabel($client): string
    {
        if (! $client) {
            return 'Client';
        }

        return $client->name ?: 'Client #' . $client->id;
    }
}
