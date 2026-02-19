<x-mail::message>
# 🔔 Change Detected: {{ $monitor->name }}

Watchdog has detected a change on the page you're monitoring.

**URL:** [{{ $monitor->url }}]({{ $monitor->url }})
@if($monitor->selector)
**Selector:** `{{ $monitor->selector }}`
@endif

---

## What Changed

**Previous value:**
```
{{ Str::limit($log->old_value, 500) }}
```

**New value:**
```
{{ Str::limit($log->new_value, 500) }}
```

---

<x-mail::button :url="$url">
View Monitor Details
</x-mail::button>

You're receiving this because you set up a monitor on Watchdog. You can update your notification preferences in your dashboard.

Thanks,<br>
{{ config('app.name') }} Team
</x-mail::message>
