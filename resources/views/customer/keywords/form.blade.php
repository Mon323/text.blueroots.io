
<div class="form-group">
    <label for="word">@lang('customer.keyword') *</label>
    <input value="{{isset($keyword) && $keyword->word?$keyword->word:old('word')}}" type="text" name="word"
    class="form-control" id="word" placeholder="@lang('customer.keyword')">
</div>

