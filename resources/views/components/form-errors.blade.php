@if($errors->any())
<div id="form-errors" class="alert alert-danger" role="alert" tabindex="-1">
  <p class="fw-semibold mb-1">Vérifiez les informations suivantes :</p>
  <ul class="mb-0">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
</div>
<script>document.getElementById('form-errors')?.focus();</script>
@endif
