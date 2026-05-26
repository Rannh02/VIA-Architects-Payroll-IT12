@extends('layouts.master')

@section('title', 'Pag-IBIG Configuration')

@section('content')
<div class="govt-container">

    <div class="content-header">
        <div>
            <h2 class="header-title">Pag-IBIG Configuration</h2>
            <p class="header-subtitle">Manage Pag-IBIG contribution settings</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-error">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- CONFIG FORM --}}
    <div class="card" style="padding:20px; max-width:600px; background:#fff; border-radius:10px;">

        <form action="{{ route('pagibig.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label>Employee Rate (%)</label>
                <input type="number" step="0.01"
                       name="employee_rate"
                       class="form-input"
                       value="{{ $config->employee_rate ?? '' }}"
                       required>
            </div>

            <div class="form-group">
                <label>Employer Rate (%)</label>
                <input type="number" step="0.01"
                       name="employer_rate"
                       class="form-input"
                       value="{{ $config->employer_rate ?? '' }}"
                       required>
            </div>

            <div class="form-group">
                <label>Maximum Contribution (₱)</label>
                <input type="number" step="0.01"
                       name="maximum_contribution"
                       class="form-input"
                       value="{{ $config->maximum_contribution ?? '' }}"
                       required>
            </div>

            <button type="submit" class="btn-primary">
                Save Configuration
            </button>
        </form>

    </div>
</div>
@endsection