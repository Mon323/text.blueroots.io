<form method="post" role="form" id="updateForm" enctype="multipart/form-data">
    @csrf
    @method('put')
    <div class="form-group">
        <label for="sender_id">@lang('customer.sender_id') *</label>
        <input type="text" name="sender_id"
               class="form-control" id="sender_id_edit"
               placeholder="@lang('customer.sender_id')">
    </div>
    {{-- <div class="form-group">
        <label for="entity_id_edit">{{trans('admin.entity_id')}} *</label>
        <input type="text" name="entity_id" class="form-control" id="entity_id_edit" placeholder="Entity  ID" required>
    </div> --}}
    <div class="form-group">
        <label for="description_edit">{{trans('customer.ticket.description')}}</label>
        <textarea type="text" name="description" class="form-control" id="description_edit" placeholder="Description"></textarea>
    </div>
    <div class="form-group">
        <label for="attach_documents">{{trans('customer.attach_supporting_documents')}} *</label>
        <div class="input-group">
            <div class="custom-file">
                <input name="attach_documents" type="file" class="custom-file-input" id="attach_documents">
                <label class="custom-file-label" for="attach_documents">Choose File</label>
            </div>
        </div>
    </div>
    <div class="modal-footer p-2">
        <button id="modal-confirm-btn" type="submit" class="btn btn-primary btn-sm">@lang('customer.submit')</button>
        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">@lang('customer.close')</button>
    </div>
</form>
