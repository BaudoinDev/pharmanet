<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>PharmaNet — Administrateurs</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  <style>
    :root { --sidebar-width: 230px; }
    body { background: #f5f6fa; margin: 0; font-family: system-ui, -apple-system, sans-serif; }

    /* ── Sidebar ── */
    .sidebar {
      position: fixed; top: 0; left: 0;
      width: var(--sidebar-width); height: 100vh;
      background: #fff; border-right: 1px solid #e9ecef;
      display: flex; flex-direction: column; z-index: 100;
    }
    .sidebar-logo { padding: 1.25rem 1rem; border-bottom: 1px solid #f0f0f0; }
    .sidebar-nav { flex: 1; padding: 1rem 0.75rem; overflow-y: auto; }
    .sidebar-nav .nav-link {
      display: flex; align-items: center; gap: 0.65rem;
      padding: 0.6rem 0.85rem; border-radius: 0.5rem;
      color: #6c757d; font-size: 0.875rem; font-weight: 500;
      transition: all 0.15s; margin-bottom: 0.125rem;
    }
    .sidebar-nav .nav-link:hover  { background: #f2ffe8; color: var(--pn-accent-hover); }
    .sidebar-nav .nav-link.active { background: #f2ffe8; color: var(--pn-accent-hover); font-weight: 600; }
    .sidebar-nav .nav-link i { font-size: 1.1rem; flex-shrink: 0; }
    .sidebar-footer { padding: 0.75rem; border-top: 1px solid #f0f0f0; }
    .btn-logout {
      display: flex; align-items: center; gap: 0.5rem;
      color: #dc3545; background: none; border: none;
      font-size: 0.875rem; font-weight: 500;
      padding: 0.55rem 0.85rem; border-radius: 0.5rem;
      width: 100%; cursor: pointer; text-align: left; margin-top: 0.5rem;
    }
    .btn-logout:hover { background: #fff0f0; }

    /* ── Main ── */
    .main-content { margin-left: var(--sidebar-width); padding: 2rem 2.25rem; min-height: 100vh; }

    /* ── Table card ── */
    .table-card { background: #fff; border-radius: 1rem; box-shadow: 0 1px 4px rgba(0,0,0,.06); overflow: hidden; }
    .table thead th {
      font-size: 0.8rem; font-weight: 600; color: #6c757d;
      border-bottom: 1px solid #f0f0f0; padding: 0.85rem 1.25rem;
      background: #fafafa; white-space: nowrap;
    }
    .table tbody td {
      font-size: 0.875rem; padding: 0.9rem 1.25rem;
      border-bottom: 1px solid #f8f8f8; vertical-align: middle; color: #374151;
    }
    .table tbody tr:last-child td { border-bottom: none; }
    .table tbody tr:hover td { background: #fafcff; }

    /* ── Admin avatar ── */
    .admin-avatar {
      width: 40px; height: 40px; border-radius: 50%;
      background: linear-gradient(135deg, var(--pn-accent), var(--pn-accent-hover));
      color: #fff; font-weight: 700; font-size: .875rem;
      display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .you-badge {
      display: inline-flex; align-items: center; gap: .25rem;
      background: #f0fdf4; border: 1px solid #bbf7d0;
      border-radius: 2rem; padding: .15rem .55rem;
      font-size: .7rem; font-weight: 600; color: #16a34a;
    }

    /* ── Btn add ── */
    .btn-add-admin {
      background: var(--pn-accent); color: #fff; border: none;
      border-radius: .65rem; padding: .6rem 1.2rem;
      font-size: .875rem; font-weight: 700; cursor: pointer;
      display: inline-flex; align-items: center; gap: .4rem;
      transition: background .15s;
    }
    .btn-add-admin:hover { background: var(--pn-accent-hover); }

    /* ── Delete btn ── */
    .btn-del {
      background: none; border: 1.5px solid #fca5a5; color: #dc2626;
      border-radius: .45rem; padding: .3rem .7rem;
      font-size: .78rem; font-weight: 600; cursor: pointer;
      transition: all .15s; display: inline-flex; align-items: center; gap: .25rem;
    }
    .btn-del:hover { background: #fef2f2; }

    /* ── Modal fields ── */
    .form-label { font-size: .82rem; font-weight: 600; color: #374151; margin-bottom: .3rem; }
    .form-control {
      border: 1.5px solid #e5e7eb; border-radius: .6rem;
      font-size: .875rem; padding: .6rem .85rem;
      transition: border-color .2s, box-shadow .2s;
    }
    .form-control:focus { border-color: var(--pn-accent); box-shadow: 0 0 0 3px rgba(126,217,87,.15); outline: none; }
    .form-control.is-invalid { border-color: #f87171; }
    .btn-submit-modal {
      background: var(--pn-accent); color: #fff; border: none;
      border-radius: .6rem; padding: .7rem 1.5rem;
      font-weight: 700; font-size: .9rem; cursor: pointer;
      transition: background .15s; width: 100%;
    }
    .btn-submit-modal:hover { background: var(--pn-accent-hover); }

    .empty-state { padding: 3.5rem 1rem; text-align: center; color: #9ca3af; }
    .empty-state i { font-size: 2.25rem; margin-bottom: .65rem; display: block; color: #d1d5db; }
  </style>
  @include('components.ui-assets')
</head>
<body class="pn-workspace">

<!-- ═══ SIDEBAR ═══ -->
@include('admin._sidebar')

<!-- ═══ CONTENU PRINCIPAL ═══ -->
<main class="main-content" id="main-content" tabindex="-1">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4 class="fw-bold mb-1">Administrateurs</h4>
      <p class="text-muted small mb-0">Gérez les comptes ayant accès au panneau d'administration.</p>
    </div>
    <button class="btn-add-admin" data-bs-toggle="modal" data-bs-target="#addAdminModal">
      <i class="ti ti-user-plus" aria-hidden="true"></i> Ajouter un administrateur
    </button>
  </div>

  <!-- Tableau -->
  <div class="table-card">
    <div class="pn-table-scroll" role="region" aria-label="Tableau défilant horizontalement" tabindex="0"><table class="table mb-0">
      <thead>
        <tr>
          <th>Administrateur</th>
          <th>Email</th>
          <th>Ajouté le</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($admins as $admin)
        <tr>
          <td>
            <div class="d-flex align-items-center gap-3">
              <div class="admin-avatar">{{ strtoupper(substr($admin->name, 0, 2)) }}</div>
              <div>
                <div class="fw-semibold">{{ $admin->name }}</div>
                @if($admin->id === Auth::id())
                  <span class="you-badge"><i class="ti ti-check" style="font-size:.7rem;" aria-hidden="true"></i> Vous</span>
                @endif
              </div>
            </div>
          </td>
          <td style="color:#6b7280;">{{ $admin->email }}</td>
          <td style="color:#6b7280;font-size:.83rem;">
            {{ $admin->created_at->format('d/m/Y') }}
            <div style="font-size:.75rem;color:#9ca3af;">{{ $admin->created_at->diffForHumans() }}</div>
          </td>
          <td class="text-end">
            @if($admin->id !== Auth::id())
              <form method="POST" action="{{ route('admin.administrateurs.supprimer', $admin) }}"
                    onsubmit="return confirm('Supprimer l\'administrateur « {{ addslashes($admin->name) }} » ?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-del">
                  <i class="ti ti-trash" aria-hidden="true"></i> Supprimer
                </button>
              </form>
            @else
              <span style="font-size:.78rem;color:#9ca3af;">—</span>
            @endif
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="4">
            <div class="empty-state">
              <i class="ti ti-shield-off" aria-hidden="true"></i>
              <p class="fw-medium mb-0" style="color:#6c757d;">Aucun administrateur trouvé</p>
            </div>
          </td>
        </tr>
        @endforelse
      </tbody>
    </table></div>
  </div>

{{ $admins->links() }}
</main>

<!-- ═══ MODAL AJOUTER ADMIN ═══ -->
<div class="modal fade" id="addAdminModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
    <div class="modal-content" style="border-radius:1rem;border:none;">
      <div class="modal-header border-0 pb-0 px-4 pt-4">
        <div>
          <h5 class="fw-bold mb-1">Nouvel administrateur</h5>
          <p class="text-muted small mb-0">Ce compte aura accès complet au panneau d'administration.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <div class="modal-body px-4 pt-3 pb-4">
        <form method="POST" action="{{ route('admin.administrateurs.store') }}">
          @csrf

          <div class="mb-3">
            <label class="form-label">Nom complet <span style="color:#dc2626;">*</span></label>
            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
              value="{{ old('name') }}" placeholder="Jean Dupont" required autofocus>
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="mb-3">
            <label class="form-label">Adresse e-mail <span style="color:#dc2626;">*</span></label>
            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
              value="{{ old('email') }}" placeholder="admin@exemple.com" required>
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="mb-3">
            <label class="form-label">Mot de passe <span style="color:#dc2626;">*</span></label>
            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
              placeholder="••••••••" required autocomplete="new-password">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="mb-4">
            <label class="form-label">Confirmer le mot de passe <span style="color:#dc2626;">*</span></label>
            <input type="password" name="password_confirmation" class="form-control"
              placeholder="••••••••" required autocomplete="new-password">
          </div>

          <button type="submit" class="btn-submit-modal">
            <i class="ti ti-user-plus me-1" aria-hidden="true"></i> Créer le compte administrateur
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

  @include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@if($errors->any())
<script>
  document.addEventListener('DOMContentLoaded', () => {
    new bootstrap.Modal(document.getElementById('addAdminModal')).show();
  });
</script>
@endif
</body>
</html>
