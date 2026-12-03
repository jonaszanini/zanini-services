@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'System Configuration')

@section('content')
    @include('admin.moore-park.partials.subnav')

    <div class="admin-card admin-card--narrow">
        <div class="admin-card__title">
            <div class="admin-label-row">
                Link para parceira
                @include('admin.partials.info-tip', [
                    'align' => 'end',
                    'label' => 'Sobre o link para parceira',
                    'text' => 'Gera uma URL secreta somente leitura. O token completo aparece só na hora de gerar ou regenerar. Só um link ativo por vez.',
                ])
            </div>
        </div>

        @if ($shareLinkUrl)
            <div class="admin-flash admin-flash--success" style="margin-bottom: 16px;">
                <div class="admin-form-help" style="margin-bottom: 8px;">Copie agora, este endereço não será mostrado de novo.</div>
                <div class="share-link-reveal">
                    <input type="text" class="admin-input" id="share-link-url" value="{{ $shareLinkUrl }}" readonly>
                    <button type="button" class="admin-btn admin-btn--primary" data-copy-target="share-link-url">Copiar</button>
                </div>
            </div>
        @endif

        @if ($shareLink && ! $shareLinkUrl)
            <dl class="share-link-meta">
                <dt>Link</dt>
                <dd><code class="share-link-meta__masked">/share/········</code></dd>
                <dt>Criado em</dt>
                <dd>{{ $shareLink->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</dd>
                <dt>Último acesso</dt>
                <dd>
                    @if ($shareLink->last_opened_at)
                        {{ $shareLink->last_opened_at->timezone(config('app.timezone'))->format('Y-m-d H:i') }}
                        <span class="admin-form-help">({{ $shareLink->open_count }} acessos)</span>
                    @else
                        <span class="admin-form-help">Nenhum acesso ainda</span>
                    @endif
                </dd>
            </dl>
        @elseif (! $shareLink && ! $shareLinkUrl)
            <p class="admin-form-help">Nenhum link ativo.</p>
        @endif

        <div class="admin-form-actions">
            @if ($shareLink)
                <form method="POST" action="{{ route('admin.moore-park.settings.share-link.regenerate') }}">
                    @csrf
                    <button type="submit" class="admin-btn admin-btn--ghost" data-confirm="Regenerar revoga o link atual e cria um novo. Continuar?">Regenerar</button>
                </form>
                <form method="POST" action="{{ route('admin.moore-park.settings.share-link.revoke') }}">
                    @csrf
                    <button type="submit" class="admin-btn admin-btn--danger admin-btn--ghost" data-confirm="Revogar o link ativo?">Revogar</button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.moore-park.settings.share-link.generate') }}">
                    @csrf
                    <button type="submit" class="admin-btn admin-btn--primary">Gerar link para Whitney</button>
                </form>
            @endif
        </div>
    </div>

    <div class="admin-card admin-card--narrow">
        <div class="admin-card__title">Partner Split Percentages</div>
        <form method="POST" action="{{ route('admin.moore-park.settings.update') }}">
            @method('PUT')
            @csrf

            <div class="admin-form-grid-2">
                <div class="admin-form-group">
                    <label for="landlord_split_percentage">{{ \App\Models\MoorePark\Transaction::partnerLabel(\App\Models\MoorePark\Transaction::PARTNER_LANDLORD) }} %</label>
                    <input id="landlord_split_percentage" name="landlord_split_percentage" type="number" step="0.01" min="0" max="100" class="admin-input @error('landlord_split_percentage') admin-input--error @enderror" value="{{ old('landlord_split_percentage', $settings->landlord_split_percentage) }}" required>
                    @error('landlord_split_percentage')
                        <div class="admin-form-error">{{ $message }}</div>
                    @enderror
                </div>
                <div class="admin-form-group">
                    <label for="manager_split_percentage">{{ \App\Models\MoorePark\Transaction::partnerLabel(\App\Models\MoorePark\Transaction::PARTNER_MANAGER) }} %</label>
                    <input id="manager_split_percentage" name="manager_split_percentage" type="number" step="0.01" min="0" max="100" class="admin-input @error('manager_split_percentage') admin-input--error @enderror" value="{{ old('manager_split_percentage', $settings->manager_split_percentage) }}" required>
                    @error('manager_split_percentage')
                        <div class="admin-form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            <div class="admin-form-help">Must add up to 100%.</div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-btn admin-btn--primary">Save Split</button>
            </div>
        </form>
    </div>

    <div class="admin-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 12px;">
            <div class="admin-card__title" style="margin-bottom: 0;">eTransfer Emails</div>
            <a href="{{ route('admin.moore-park.etransfer-emails.create') }}" class="admin-btn admin-btn--primary admin-btn--sm">+ Add</a>
        </div>

        <div class="admin-table-scroll">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Label</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($etransferEmails as $email)
                        <tr>
                            <td>{{ $email->label }}</td>
                            <td>{{ $email->email }}</td>
                            <td><span class="admin-badge admin-badge--{{ $email->is_active ? 'active' : 'archived' }}">{{ $email->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>
                                <div class="admin-table__actions">
                                    <a href="{{ route('admin.moore-park.etransfer-emails.edit', $email) }}" class="admin-btn admin-btn--ghost admin-btn--sm">Edit</a>
                                    <form method="POST" action="{{ route('admin.moore-park.etransfer-emails.destroy', $email) }}" data-confirm="Remove this eTransfer email?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="admin-table__empty">No eTransfer emails configured yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="admin-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 12px;">
            <div class="admin-card__title" style="margin-bottom: 0;">Recurring Utilities</div>
            <a href="{{ route('admin.moore-park.utilities.create') }}" class="admin-btn admin-btn--primary admin-btn--sm">+ Add</a>
        </div>

        <div class="admin-table-scroll">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Monthly Amount</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($utilities as $utility)
                        <tr>
                            <td>{{ $utility->name }}</td>
                            <td>
                                @if ($utility->is_variable_amount)
                                    <span class="admin-badge admin-badge--pending">Variable</span>
                                @else
                                    ${{ number_format($utility->amount, 2) }}
                                @endif
                            </td>
                            <td><span class="admin-badge admin-badge--{{ $utility->is_active ? 'active' : 'archived' }}">{{ $utility->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>
                                <div class="admin-table__actions">
                                    <a href="{{ route('admin.moore-park.utilities.edit', $utility) }}" class="admin-btn admin-btn--ghost admin-btn--sm">Edit</a>
                                    <form method="POST" action="{{ route('admin.moore-park.utilities.destroy', $utility) }}" data-confirm="Remove this utility?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="admin-table__empty">No recurring utilities configured yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card__title">
            <div class="admin-label-row">
                Rent activity
                @include('admin.partials.info-tip', [
                    'align' => 'end',
                    'label' => 'About rent activity',
                    'text' => 'Admin changes to rent lines are listed here, including who made them, when, the amount, and the reason if one was entered.',
                ])
            </div>
        </div>
        <div class="admin-table-scroll">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Who</th>
                        <th>Action</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($auditLogs as $log)
                        <tr>
                            <td>{{ $log->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</td>
                            <td>{{ $log->actor }}</td>
                            <td>{{ $log->actionLabel() }}</td>
                            <td>
                                {{ $log->details }}
                                @if ($log->reason)
                                    Reason: {{ $log->reason }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="admin-table__empty">No rent activity recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
