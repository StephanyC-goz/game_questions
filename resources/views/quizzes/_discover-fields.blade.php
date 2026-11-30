<div class="two-col-fields">
<label>Categoría<select name="category" required>@foreach(\App\Models\Quiz::CATEGORIES as $key=>$label)<option value="{{ $key }}" @selected(old('category',$quiz->category ?? 'general')===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Nivel<select name="level" required>@foreach(\App\Models\Quiz::LEVELS as $key=>$label)<option value="{{ $key }}" @selected(old('level',$quiz->level ?? 'general')===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Público<select name="audience" required>@foreach(\App\Models\Quiz::AUDIENCES as $key=>$label)<option value="{{ $key }}" @selected(old('audience',$quiz->audience ?? 'todos')===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Etiquetas<input name="tags" maxlength="255" value="{{ old('tags',$quiz->tags ?? '') }}" placeholder="Ej. Linux, Windows, redes"></label>
</div>
<label class="check-card"><input type="checkbox" name="is_listed" value="1" @checked(old('is_listed',$quiz->is_listed ?? false))><span><strong>Compartir en Descubrir</strong><small>Cuando publiques el cuestionario, otros usuarios podrán practicarlo y presentarlo. Los borradores no aparecen.</small></span></label>
