@extends('layouts.app')
@section('content')
{!! $pfPre ?? '' !!}
<style>
.users-page{--u-border:#e3e8ef;--u-muted:#64748b;--u-ink:#172033; color:var(--u-ink)}
.users-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin:8px 0 20px}
.users-heading h2{margin:0 0 5px;font-size:26px;letter-spacing:-.4px}
.users-subtitle{margin:0;color:var(--u-muted);font-size:13px}
.users-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:9px 13px;border:1px solid transparent;border-radius:8px;text-decoration:none;font-size:12px;font-weight:700;letter-spacing:.2px;cursor:pointer;line-height:1.2;white-space:nowrap}
.users-btn-primary{background:#174ea6;color:#fff!important}
.users-btn-primary:hover{background:#123e86}
.users-btn-light{background:#fff;border-color:#d8e0ea;color:#334155!important}
.users-btn-light:hover{background:#f8fafc}
.users-btn-danger{background:#fff1f2;border-color:#fecdd3;color:#be123c}
.users-btn-danger:hover{background:#ffe4e6}
.users-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:18px}
.users-stat{background:#fff;border:1px solid var(--u-border);border-radius:12px;padding:16px;min-width:0}
.users-stat-label{font-size:12px;color:var(--u-muted);font-weight:600;margin-bottom:8px}
.users-stat-value{font-size:26px;font-weight:750;line-height:1.1;letter-spacing:-.5px}
.users-stat-note{font-size:11px;color:var(--u-muted);margin-top:6px}
.users-panel{background:#fff;border:1px solid var(--u-border);border-radius:12px;overflow:hidden;margin-bottom:18px}
.users-panel-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:17px 18px;border-bottom:1px solid var(--u-border);flex-wrap:wrap}
.users-panel-head h3{font-size:15px;margin:0}
.users-panel-body{padding:18px}
.users-toolbar{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.users-search{width:min(340px,100%);min-width:210px;position:relative}
.users-search input{width:100%;box-sizing:border-box;border:1px solid #d5dde8;border-radius:8px;padding:10px 12px;font-size:13px;background:#fff}
.users-filter{border:1px solid #d5dde8;border-radius:8px;padding:10px 12px;background:#fff;font-size:13px;color:#334155}
.users-table-wrap{width:100%;overflow-x:auto}
.users-table{width:100%;border-collapse:separate;border-spacing:0;min-width:780px}
.users-table th{background:#f8fafc;color:#64748b;text-transform:uppercase;font-size:10px;letter-spacing:.7px;font-weight:750;text-align:left;padding:12px 15px;border-bottom:1px solid var(--u-border);white-space:nowrap}
.users-table td{padding:13px 15px;border-bottom:1px solid #edf1f5;font-size:13px;vertical-align:middle}
.users-table tbody tr:last-child td{border-bottom:0}
.users-table tbody tr:hover{background:#fafcff}
.users-user{display:flex;align-items:center;gap:10px;min-width:160px}
.users-avatar{width:34px;height:34px;border-radius:10px;background:#eaf1ff;color:#174ea6;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;flex-shrink:0}
.users-user-name{font-weight:700;color:#172033}
.users-user-sub{font-size:11px;color:#64748b;margin-top:3px}
.users-pill{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:999px;font-size:10px;font-weight:800;letter-spacing:.35px;white-space:nowrap}
.users-pill:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.users-active{color:#15803d;background:#dcfce7}
.users-inactive{color:#b45309;background:#fef3c7}
.users-online{color:#166534;background:#dcfce7}
.users-offline{color:#64748b;background:#f1f5f9}
.users-online:before,.users-offline:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor;display:inline-block}
.users-role-admin{color:#4338ca;background:#eef2ff}
.users-role-staff{color:#0369a1;background:#e0f2fe}
.users-role-operator{color:#475569;background:#f1f5f9}
.users-role-monitor{color:#9f1239;background:#ffe4e6}
.users-role-analyst{color:#115e59;background:#ccfbf1}
.users-role-developer{color:#7c2d12;background:#ffedd5}
.users-actions{display:flex;align-items:center;gap:7px;white-space:nowrap}
.users-empty{display:none;text-align:center;padding:32px 16px;color:#64748b;font-size:13px}
.users-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px}
.users-field label{display:block;font-size:12px;font-weight:700;color:#334155;margin:0 0 7px}
.users-field input,.users-field select{width:100%;box-sizing:border-box;border:1px solid #d5dde8;border-radius:8px;padding:11px 12px;background:#fff;color:#172033;font-size:13px;min-height:41px}
.users-field input:focus,.users-field select:focus,.users-search input:focus,.users-filter:focus{outline:2px solid #bfdbfe;border-color:#60a5fa}
.users-help{font-size:11px;color:#64748b;margin-top:6px;line-height:1.45}
.users-password-wrap{display:flex;gap:8px}
.users-password-wrap input{flex:1;min-width:0}
.users-form-footer{display:flex;align-items:center;gap:9px;flex-wrap:wrap;border-top:1px solid var(--u-border);margin-top:20px;padding-top:17px}
.users-form-note{font-size:11px;color:#64748b;margin-left:auto}
.users-tabs{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 18px;border-bottom:1px solid var(--u-border)}
.users-tab{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;margin-bottom:-1px;border:1px solid transparent;border-bottom:0;border-radius:9px 9px 0 0;font-size:13px;font-weight:700;color:#64748b;text-decoration:none}
.users-tab:hover{color:#143d24;background:#f4f8f3}
.users-tab.on{background:#fff;color:#143d24;border-color:var(--u-border);box-shadow:inset 0 3px 0 #1f4d2e}
.users-tab .auth-badge{margin-left:0}
.rq-chips{display:flex;gap:8px;flex-wrap:wrap}
.rq-chip{display:inline-flex;align-items:center;gap:7px;padding:7px 12px;border:1px solid #d5dde8;border-radius:999px;background:#fff;font-size:12px;font-weight:700;color:#475569;text-decoration:none}
.rq-chip b{font-size:11px;padding:1px 7px;border-radius:999px;background:#eef2f6;color:#334155}
.rq-chip:hover{background:#f8fafc}
.rq-chip.on{background:#143d24;border-color:#143d24;color:#fff}
.rq-chip.on b{background:rgba(255,255,255,.2);color:#fff}
.users-pending{color:#b45309;background:#fef3c7}
.users-rejected{color:#be123c;background:#ffe4e6}
.rq-access{max-width:300px;white-space:normal;line-height:1.4;color:#334155}
.rq-note{margin-top:5px;font-size:11px;color:#64748b;white-space:normal;max-width:260px;line-height:1.4}
.rq-ov{position:fixed;inset:0;z-index:9000;display:none;align-items:center;justify-content:center;padding:14px;background:rgba(8,20,12,.55)}
.rq-ov.open{display:flex}
.rq-win{width:100%;max-width:560px;max-height:calc(100vh - 28px);overflow-y:auto;background:#fff;border-radius:14px;box-shadow:0 24px 60px -10px rgba(0,0,0,.5)}
.rq-win-h{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid var(--u-border)}
.rq-win-h h3{margin:0;font-size:16px}
.rq-x{border:0;background:none;font-size:22px;line-height:1;cursor:pointer;color:#64748b;padding:2px 6px;border-radius:6px}
.rq-x:hover{background:#f1f5f9}
.rq-win-b{padding:16px 18px 18px}
.rq-sum{display:grid;grid-template-columns:110px minmax(0,1fr);gap:7px 12px;margin:0 0 16px;font-size:13px}
.rq-sum dt{color:#64748b;font-weight:600}.rq-sum dd{margin:0;color:#172033;overflow-wrap:anywhere}
.rq-sec{border-top:1px solid var(--u-border);padding-top:14px;margin-top:14px}
.rq-sec h4{margin:0 0 10px;font-size:13px}
.rq-sec textarea{width:100%;box-sizing:border-box;border:1px solid #d5dde8;border-radius:8px;padding:10px 12px;font-size:13px;min-height:72px;resize:vertical;font-family:inherit}
.rq-sec textarea:focus{outline:2px solid #fecdd3;border-color:#fb7185}
.users-btn-approve{background:#1f4d2e;color:#fff!important}.users-btn-approve:hover{background:#143d24}
@media(max-width:760px){.users-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.users-panel-body{padding:12px}.users-form-grid{grid-template-columns:1fr}.users-heading h2{font-size:23px}.users-form-note{margin-left:0;width:100%}}
@media(max-width:400px){.users-stats{gap:8px}.users-stat{padding:12px}.users-stat-value{font-size:22px}}
</style>
<div class="users-page">
  <div class="users-heading">
    <div>
      <h2>User Management</h2>
      <p class="users-subtitle">Manage accounts, access roles, registered email addresses, and account status.</p>
    </div>
    @if (!$isNew && !($edit !== '' && isset($users[$edit])) && $tab !== 'requests')
      <a class="users-btn users-btn-primary" href="users.php?new=1">＋ Add User</a>
    @endif
  </div>
  @if (!$isNew && !($edit !== '' && isset($users[$edit])))
  <nav class="users-tabs" aria-label="User management sections">
    <a class="users-tab{{ $tab === 'accounts' ? ' on' : '' }}" href="users.php"{!! $tab === 'accounts' ? ' aria-current="page"' : '' !!}>Accounts</a>
    <a class="users-tab{{ $tab === 'requests' ? ' on' : '' }}" href="users.php?tab=requests"{!! $tab === 'requests' ? ' aria-current="page"' : '' !!}>Registration Requests{!! $regCounts['pending'] > 0 ? ' <span class="auth-badge">' . (int)$regCounts['pending'] . '</span>' : '' !!}</a>
  </nav>
  @endif

  @if ($isNew || ($edit !== '' && isset($users[$edit])))<?php $u = $isNew ? ['username' => '', 'name' => '', 'email' => '', 'role' => 'operator', 'status' => 'ACTIVE'] : $users[$edit]; ?>
  <section class="users-panel">
    <div class="users-panel-head">
      <div>
        <h3>{!! $isNew ? 'Create User Account' : 'Edit User Account' !!}</h3>
        <p class="users-subtitle" style="margin-top:5px">{!! $isNew ? 'Add a user and assign the appropriate system access.' : 'Update account details and permissions.' !!}</p>
      </div>
      <span class="users-pill {!! ($u['status'] ?? 'ACTIVE') === 'ACTIVE' ? 'users-active' : 'users-inactive' !!}">{{ $u['status'] ?? 'ACTIVE' }}</span>
    </div>
    <div class="users-panel-body">
      <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="{{ app_csrf() }}">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="orig" value="{!! $isNew ? '' : h($u['username']) !!}">
        <div class="users-form-grid">
          <div class="users-field">
            <label for="user-username">Username <span aria-hidden="true">*</span></label>
            <input id="user-username" name="username" value="{{ $u['username'] }}" maxlength="30" pattern="[A-Za-z0-9_.\-]{3,30}" autocomplete="off" {!! $isNew ? 'required' : 'readonly' !!}>
            <div class="users-help">{!! $isNew ? '3–30 characters. Letters, numbers, periods, underscores, and hyphens.' : 'Username cannot be changed after account creation.' !!}</div>
          </div>
          <div class="users-field">
            <label for="user-name">Full Name <span aria-hidden="true">*</span></label>
            <input id="user-name" name="name" value="{{ $u['name'] }}" maxlength="60" autocomplete="name" required>
          </div>
          <div class="users-field">
            <label for="user-email">Registered Email (OTP) <span aria-hidden="true">*</span></label>
            <input id="user-email" type="email" name="email" value="{{ $u['email'] ?? '' }}" placeholder="user@example.com" autocomplete="email" required>
            <div class="users-help">Use the email address associated with this account's verification codes.</div>
          </div>
          <div class="users-field">
            <label for="user-role">Access Role <span aria-hidden="true">*</span></label>
            <select id="user-role" name="role" required>
              <option value="operator"{!! ($u['role'] ?? 'operator') === 'operator' ? ' selected' : '' !!}>Operator — Create loading tickets</option>
              <option value="staff"{!! ($u['role'] ?? '') === 'staff' ? ' selected' : '' !!}>Staff — Authority to Withdraw</option>
              <option value="monitoring_officer"{!! ($u['role'] ?? '') === 'monitoring_officer' ? ' selected' : '' !!}>Monitoring Officer — Dashboard, History and Messages</option>
              <option value="fuel_operations_analyst"{!! ($u['role'] ?? '') === 'fuel_operations_analyst' ? ' selected' : '' !!}>Fuel Operations Analyst — Dashboard, History, Messages and read-only Fuel Tank Loading Planner</option>
              <option value="admin"{!! ($u['role'] ?? '') === 'admin' ? ' selected' : '' !!}>Administrator — Manage trucks and users </option>
                @if (app_is_developer_mode())<option value="developer"{!! ($u['role'] ?? '') === 'developer' ? ' selected' : '' !!}>Developer — Every page, plus the &ldquo;Viewing as&rdquo; role switcher</option>@endif
            </select>
            <div class="users-help" id="role-help">Choose only the access required for this person's responsibilities.</div>
          </div>
          <div class="users-field">
            <label for="user-status">Account Status <span aria-hidden="true">*</span></label>
            <select id="user-status" name="status" required>
              <option value="ACTIVE"{!! ($u['status'] ?? 'ACTIVE') === 'ACTIVE' ? ' selected' : '' !!}>Active — Can access the system</option>
              <option value="INACTIVE"{!! ($u['status'] ?? '') === 'INACTIVE' ? ' selected' : '' !!}>Inactive — Account disabled</option>
            </select>
          </div>
          <div class="users-field">
            <label for="user-password">Password {!! $isNew ? '<span aria-hidden="true">*</span>' : '' !!}</label>
            <div class="users-password-wrap">
              <input id="user-password" type="password" name="password" minlength="6" {!! $isNew ? 'required' : '' !!} autocomplete="new-password" placeholder="{!! $isNew ? 'At least 6 characters' : 'Leave blank to keep current password' !!}">
              <button type="button" class="users-btn users-btn-light" id="toggle-password" aria-controls="user-password" aria-pressed="false">Show</button>
            </div>
            <div class="users-help">{!! $isNew ? 'Use at least 6 characters. A password hash is stored, not the plain-text password.' : 'Enter a new password only if you want to reset it. Leave blank to keep the existing password.' !!}</div>
          </div>
        </div>
        <div class="users-form-footer">
          <button type="submit" class="users-btn users-btn-primary">{!! $isNew ? 'Create Account' : 'Save Changes' !!}</button>
          <a class="users-btn users-btn-light" href="users.php">Cancel</a>
          <span class="users-form-note">Fields marked * are required.</span>
        </div>
      </form>
    </div>
  </section>
  @elseif ($tab === 'requests')
  <section class="users-panel">
    <div class="users-panel-head">
      <div>
        <h3>New Registrations</h3>
        <p class="users-subtitle" style="margin-top:5px">Review people who asked for an account. Approving creates the account with the role you assign; rejecting asks for a reason.</p>
      </div>
      <div class="rq-chips">
        @foreach (['pending' => 'Pending', 'rejected' => 'Rejected', 'approved' => 'Approved', 'unverified' => 'Unverified'] as $fk => $fl)
          <a class="rq-chip{{ $rf === $fk ? ' on' : '' }}" href="users.php?tab=requests&amp;rf={{ $fk }}">{{ $fl }} <b>{{ (int)$regCounts[$fk] }}</b></a>
        @endforeach
        <a class="rq-chip{{ $rf === 'all' ? ' on' : '' }}" href="users.php?tab=requests&amp;rf=all">All</a>
      </div>
    </div>
    <div class="users-table-wrap">
      <table class="users-table" style="min-width:860px">
        <thead><tr><th>Requester</th><th>Role / access requested</th><th>Submitted</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($regRows as $r)<?php $rs = (string)$r['status'];
            $initial = strtoupper(substr(trim((string)$r['full_name']), 0, 1)); ?>
          <tr>
            <td><div class="users-user"><div class="users-avatar">{{ $initial ?: 'U' }}</div><div><div class="users-user-name">{{ $r['full_name'] }}</div><div class="users-user-sub">{{ $r['email'] }}</div>@if (!empty($r['requested_username']))<div class="users-user-sub">Requested username: {{ $r['requested_username'] }}</div>@endif</div></div></td>
            <td><div class="rq-access">{{ $r['requested_access'] }}</div></td>
            <td style="white-space:nowrap">{{ $r['created_at'] }}</td>
            <td>
              @if ($rs === 'PENDING')<span class="users-pill users-pending">AWAITING REVIEW</span><div class="rq-note">Email verified {{ $r['verified_at'] }}</div>
              @elseif ($rs === 'APPROVED')<span class="users-pill users-active">APPROVED</span><div class="rq-note">{{ '@' . $r['assigned_username'] }} · {{ explode(' — ', (string)($regRoles[$r['assigned_role']] ?? $r['assigned_role']))[0] }}<br>by {{ $r['reviewed_by'] }}, {{ $r['reviewed_at'] }}</div>
              @elseif ($rs === 'REJECTED')<span class="users-pill users-rejected">REJECTED</span><div class="rq-note">{{ $r['reject_reason'] }}<br>by {{ $r['reviewed_by'] }}, {{ $r['reviewed_at'] }}</div>
              @else<span class="users-pill users-offline">EMAIL NOT VERIFIED</span>@endif
            </td>
            <td><div class="users-actions">
              @if ($rs === 'PENDING')
                <button type="button" class="users-btn users-btn-primary js-review" data-id="{{ (int)$r['id'] }}" data-name="{{ $r['full_name'] }}" data-email="{{ $r['email'] }}" data-access="{{ $r['requested_access'] }}" data-submitted="{{ $r['created_at'] }}" data-suggest="{{ $r['suggest'] ?? '' }}">Review</button>
              @else
                <form method="post" style="display:inline;margin:0" class="rq-remove" data-name="{{ $r['full_name'] }}">
                  <input type="hidden" name="csrf" value="{{ app_csrf() }}"><input type="hidden" name="action" value="delete_request"><input type="hidden" name="rid" value="{{ (int)$r['id'] }}"><input type="hidden" name="rf" value="{{ $rf }}">
                  <button type="submit" class="users-btn users-btn-light">Remove</button>
                </form>
              @endif
            </div></td>
          </tr>
        @empty
          <tr><td colspan="5" style="text-align:center;padding:32px 16px;color:#64748b">No {{ $rf === 'all' ? '' : $rf . ' ' }}registration requests.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </section>

  <div class="rq-ov" id="rq-ov" aria-hidden="true">
    <div class="rq-win" role="dialog" aria-modal="true" aria-labelledby="rq-title">
      <div class="rq-win-h"><div><h3 id="rq-title">Review account request</h3><p class="users-subtitle" style="margin-top:4px">Assign a role to approve, or reject with a reason.</p></div><button type="button" class="rq-x" id="rq-close" aria-label="Close">×</button></div>
      <div class="rq-win-b">
        <dl class="rq-sum">
          <dt>Full name</dt><dd id="rq-name"></dd>
          <dt>Email</dt><dd id="rq-email"></dd>
          <dt>Submitted</dt><dd id="rq-submitted"></dd>
          <dt>Requested access</dt><dd id="rq-access"></dd>
        </dl>
        <form method="post" id="rq-approve" autocomplete="off">
          <input type="hidden" name="csrf" value="{{ app_csrf() }}"><input type="hidden" name="action" value="approve_request"><input type="hidden" name="rid" id="rq-aid" value="">
          <div class="users-form-grid">
            <div class="users-field"><label for="rq-role">Assign role <span aria-hidden="true">*</span></label>
              <select id="rq-role" name="role" required>
                <option value="">Select a role…</option>
                @foreach ($regRoles as $rk => $rl)<option value="{{ $rk }}">{{ $rl }}</option>@endforeach
              </select></div>
            <div class="users-field"><label for="rq-username">Username <span aria-hidden="true">*</span></label>
              <input id="rq-username" name="username" maxlength="30" pattern="[A-Za-z0-9_.\-]{3,30}" required>
              <div class="users-help">The person can sign in with this username or their email.</div></div>
          </div>
          <div class="users-form-footer" style="margin-top:14px;padding-top:14px"><button type="submit" class="users-btn users-btn-approve">Approve &amp; Create Account</button></div>
        </form>
        <form method="post" id="rq-reject" class="rq-sec">
          <input type="hidden" name="csrf" value="{{ app_csrf() }}"><input type="hidden" name="action" value="reject_request"><input type="hidden" name="rid" id="rq-rid" value="">
          <h4>Or reject this request</h4>
          <div class="users-field"><label for="rq-reason">Reason <span aria-hidden="true">*</span></label><textarea id="rq-reason" name="reason" maxlength="300" placeholder="Shown to the requester, e.g. We could not confirm your employment." required></textarea></div>
          <div class="users-form-footer" style="margin-top:12px;padding-top:0;border:0"><button type="submit" class="users-btn users-btn-danger">Reject Request</button><button type="button" class="users-btn users-btn-light" id="rq-cancel">Cancel</button></div>
        </form>
      </div>
    </div>
  </div>
  <script>
  (function(){
    var ov=document.getElementById('rq-ov'); if(!ov) return;
    var $=function(id){return document.getElementById(id);}, last=null;
    function open(b){
      last=b; $('rq-name').textContent=b.dataset.name||''; $('rq-email').textContent=b.dataset.email||'';
      $('rq-submitted').textContent=b.dataset.submitted||''; $('rq-access').textContent=b.dataset.access||'';
      $('rq-aid').value=b.dataset.id; $('rq-rid').value=b.dataset.id;
      $('rq-username').value=b.dataset.suggest||''; $('rq-role').value=''; $('rq-reason').value='';
      ov.classList.add('open'); ov.setAttribute('aria-hidden','false'); document.body.style.overflow='hidden'; $('rq-role').focus();
    }
    function close(){ ov.classList.remove('open'); ov.setAttribute('aria-hidden','true'); document.body.style.overflow=''; if(last) last.focus(); }
    Array.prototype.forEach.call(document.querySelectorAll('.js-review'),function(b){b.addEventListener('click',function(){open(b);});});
    $('rq-close').addEventListener('click',close); $('rq-cancel').addEventListener('click',close);
    ov.addEventListener('mousedown',function(e){ if(e.target===ov) close(); });
    document.addEventListener('keydown',function(e){ if(e.key==='Escape'&&ov.classList.contains('open')) close(); });
    $('rq-approve').addEventListener('submit',function(e){
      var r=$('rq-role'); var t=r.options[r.selectedIndex].text.split(' — ')[0];
      if(!window.confirm('Approve '+$('rq-name').textContent+' as '+t+'?')) e.preventDefault();
    });
    $('rq-reject').addEventListener('submit',function(e){ if(!window.confirm('Reject the request from '+$('rq-name').textContent+'?')) e.preventDefault(); });
    Array.prototype.forEach.call(document.querySelectorAll('.rq-remove'),function(f){f.addEventListener('submit',function(e){ if(!window.confirm('Remove the request from '+(f.dataset.name||'this person')+'? This cannot be undone.')) e.preventDefault(); });});
  })();
  </script>

  @else
  <div class="users-stats">
    <div class="users-stat"><div class="users-stat-label">Total Accounts</div><div class="users-stat-value">{!! $totalUsers !!}</div><div class="users-stat-note">All registered users</div></div>
    <div class="users-stat"><div class="users-stat-label">Active Accounts</div><div class="users-stat-value">{!! $activeUsers !!}</div><div class="users-stat-note">Currently marked active</div></div>
    <div class="users-stat"><div class="users-stat-label">Inactive Accounts</div><div class="users-stat-value">{!! $inactiveUsers !!}</div><div class="users-stat-note">Currently marked inactive</div></div>
    <div class="users-stat"><div class="users-stat-label">Active Administrators</div><div class="users-stat-value">{!! $adminUsers !!}</div><div class="users-stat-note">Accounts with admin access</div></div>
  </div>

  <section class="users-panel">
    <div class="users-panel-head">
      <div>
        <h3>Registered Accounts</h3>
        <p class="users-subtitle" style="margin-top:5px"><span id="users-visible-count">{!! $totalUsers !!}</span> account(s) shown</p>
      </div>
      <div class="users-toolbar">
        <div class="users-search"><input id="users-search" type="search" placeholder="Search username, name, or email…" aria-label="Search users"></div>
        <select id="users-role-filter" class="users-filter" aria-label="Filter by role">
          <option value="">All roles</option><option value="admin">Administrator</option><option value="staff">Staff</option><option value="operator">Operator</option><option value="monitoring_officer">Monitoring Officer</option><option value="fuel_operations_analyst">Fuel Operations Analyst</option>
          @if (app_is_developer_mode())<option value="developer">Developer</option>@endif
        </select>
        <select id="users-status-filter" class="users-filter" aria-label="Filter by status">
          <option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option>
        </select>
      </div>
    </div>
    <div class="users-table-wrap">
      <table class="users-table" id="users-table">
        <thead><tr><th>User</th><th>Registered Email</th><th>Access Role</th><th>Account Status</th><th>Online Status</th><th>Actions</th></tr></thead>
        <tbody>
        @foreach ($users as $k => $u)<?php $role = in_array(($u['role'] ?? ''), ['admin','staff','operator','monitoring_officer','fuel_operations_analyst', 'developer'], true) ? $u['role'] : 'operator';
            $status = (($u['status'] ?? 'ACTIVE') === 'INACTIVE') ? 'inactive' : 'active';
            $initial = strtoupper(substr(trim((string)($u['name'] ?: $u['username'])), 0, 1));
            $isSelf = $k === $currentUser; ?>
          <tr data-search="{{ strtolower(($u['username'] ?? '') . ' ' . ($u['name'] ?? '') . ' ' . ($u['email'] ?? '')) }}" data-role="{{ $role }}" data-status="{{ $status }}">
            <td>
              <div class="users-user">
                <div class="users-avatar">{{ $initial ?: 'U' }}</div>
                <div><div class="users-user-name">{{ $u['name'] ?: $u['username'] }}{!! $isSelf ? ' <span style="font-size:10px;color:#64748b;font-weight:600">(You)</span>' : '' !!}</div>
                  <div class="users-user-sub">{{ '@' . $u['username'] }}</div>
                </div>
              </div>
            </td>
            <td>{!! h($u['email'] ?? '') ?: '<span style="color:#94a3b8">Not provided</span>' !!}</td>
                       <td><span class="users-pill {!! ['admin' => 'users-role-admin', 'staff' => 'users-role-staff', 'fuel_operations_analyst' => 'users-role-analyst', 'monitoring_officer' => 'users-role-monitor', 'developer' => 'users-role-developer'][$role] ?? 'users-role-operator' !!}">{!! ['admin' => 'ADMINISTRATOR', 'monitoring_officer' => 'MONITORING OFFICER', 'fuel_operations_analyst' => 'FUEL OPERATIONS ANALYST', 'developer' => 'DEVELOPER'][$role] ?? strtoupper($role) !!}</span></td>
            <td><span class="users-pill {!! $status === 'active' ? 'users-active' : 'users-inactive' !!}">{!! strtoupper($status) !!}</span></td>
            <td><span class="users-pill {!! isset($onlineUsers[strtolower((string)$u['username'])]) ? 'users-online' : 'users-offline' !!} js-online-status" data-username="{{ strtolower((string)$u['username']) }}">{!! isset($onlineUsers[strtolower((string)$u['username'])]) ? 'ONLINE' : 'OFFLINE' !!}</span></td>
            <td><div class="users-actions">
              <a class="users-btn users-btn-light" href="users.php?edit={!! urlencode($k) !!}">Edit</a>
              @if (!$isSelf)
              <form method="post" style="display:inline;margin:0" class="users-delete-form" data-username="{{ $u['username'] }}">
                <input type="hidden" name="csrf" value="{{ app_csrf() }}">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="username" value="{{ $u['username'] }}">
                <button type="submit" class="users-btn users-btn-danger">Delete</button>
              </form>
              @endif
            </div>
          </td>
          </tr>
        @endforeach
        </tbody>
      </table>
      <div class="users-empty" id="users-empty">No accounts match your search or selected filters.</div>
    </div>
  </section>
  @endif
</div>
<script>
(function(){
  const search = document.getElementById('users-search');
  const role = document.getElementById('users-role-filter');
  const status = document.getElementById('users-status-filter');
  const table = document.getElementById('users-table');
  if (search && role && status && table) {
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const count = document.getElementById('users-visible-count');
    const empty = document.getElementById('users-empty');
    function filterUsers() {
      const q = search.value.trim().toLowerCase();
      let visible = 0;
      rows.forEach(function(row) {
        const match = (row.dataset.search || '').includes(q)
          && (!role.value || row.dataset.role === role.value)
          && (!status.value || row.dataset.status === status.value);
        row.style.display = match ? '' : 'none';
        if (match) visible++;
      });
      count.textContent = visible;
      empty.style.display = visible ? 'none' : 'block';
      table.style.display = visible ? 'table' : 'none';
    }
    search.addEventListener('input', filterUsers);
    role.addEventListener('change', filterUsers);
    status.addEventListener('change', filterUsers);
  }
  const presenceBadges = Array.from(document.querySelectorAll('.js-online-status'));
  if (presenceBadges.length) {
    function refreshPresence() {
      if (document.hidden) return;
      fetch('users.php?presence=1&_=' + Date.now(), {credentials:'same-origin', cache:'no-store'})
        .then(function(r){ return r.ok ? r.json() : null; })
        .then(function(data){
          if (!data || !data.ok || !Array.isArray(data.online)) return;
          const online = new Set(data.online.map(function(name){ return String(name).toLowerCase(); }));
          presenceBadges.forEach(function(badge){
            const isOnline = online.has((badge.dataset.username || '').toLowerCase());
            badge.textContent = isOnline ? 'ONLINE' : 'OFFLINE';
            badge.classList.toggle('users-online', isOnline);
            badge.classList.toggle('users-offline', !isOnline);
          });
        }).catch(function(){});
    }
    refreshPresence();
    setInterval(refreshPresence, 15000);
    document.addEventListener('visibilitychange', function(){ if (!document.hidden) refreshPresence(); });
  }

  const toggle = document.getElementById('toggle-password');
  const password = document.getElementById('user-password');
  if (toggle && password) {
    toggle.addEventListener('click', function() {
      const showing = password.type === 'text';
      password.type = showing ? 'password' : 'text';
      toggle.textContent = showing ? 'Show' : 'Hide';
      toggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
    });
  }
  document.querySelectorAll('.users-delete-form').forEach(function(form) {
    form.addEventListener('submit', function(event) {
      const username = form.dataset.username || 'this user';
      if (!window.confirm('Delete the account "' + username + '"? This action cannot be undone.')) {
        event.preventDefault();
      }
    });
  });
})();
</script>
@endsection
