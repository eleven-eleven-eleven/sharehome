@extends('layouts.admin')
@section('title', __('app.residents.edit.title'))
@section('hide_title', '1')

@section('content')
<form action="{{ route('user.residents.update', $resident) }}" method="POST" enctype="multipart/form-data" class="profile-edit">
    @csrf
    @method('PATCH')

{{-- 入力カード --}}
<div class="card-panel profile-edit-main">
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul style="margin:0; padding-left:1.2rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

        <div class="form-group">
            <label>{{ __('app.residents.edit.label_name') }}</label>
            <input type="text" name="name" value="{{ old('name', $resident->name) }}" style="width:100%;">
            @error('name') <span style="color:#c62828; font-size:.8rem;">{{ $message }}</span> @enderror
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_work') }}</label>
            <input type="text" name="job" value="{{ old('job', $resident->job) }}" style="width:100%;">
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_likes') }}</label>
            <input type="text" name="likes" value="{{ old('likes', $resident->likes) }}" style="width:100%;">
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_cant_eat') }}</label>
            <input type="text" name="cant_eat" value="{{ old('cant_eat', $resident->cant_eat) }}" style="width:100%;">
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_birthplace') }}</label>
            <input type="text" name="birthplace" value="{{ old('birthplace', $resident->birthplace) }}" style="width:100%;">
        </div>

        {{-- 部屋番号はユーザー側では編集できない（管理側のみの項目） --}}

        <div class="form-group">
            <label>{{ __('app.residents.edit.label_bio') }}</label>
            <textarea name="bio" rows="6" style="width:100%;">{{old('bio',$resident->bio)}}</textarea>
        </div>

        {{-- formタグに enctype="multipart/form-data" があるか確認（既存の画像アップがあるなら多分ある） --}}
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_photos') }}</label>
            <input type="file" name="photos[]" multiple accept="image/*">
        </div>

        <button type="submit" class="btn btn-brand">{{ __('app.residents.edit.submit') }}</button>
</div>

{{-- アイコン画像カード（選んだ画像を、保存前に実際の表示と同じ丸い形で確認できる） --}}
<div class="card-panel profile-edit-icon">
    <div class="profile-edit-icon-title">{{ __('app.residents.edit.label_picture') }}</div>
    <img id="icon-preview" class="profile-icon" alt="{{ __('app.residents.edit.picture_preview') }}"
         @if($resident->image_path) src="{{ asset('storage/' . $resident->image_path) }}" @else hidden @endif>
    <div id="icon-initial" class="profile-icon profile-icon-initial" @if($resident->image_path) hidden @endif>{{ mb_substr($resident->name, 0, 1) }}</div>
    <div id="icon-status" class="profile-edit-icon-note" data-selected="{{ __('app.residents.edit.picture_selected') }}">{{ __('app.residents.edit.picture_hint') }}</div>
    <label for="icon-input" class="btn btn-brand-outline profile-edit-icon-button">{{ __('app.residents.edit.picture_choose') }}</label>
    <input type="file" id="icon-input" name="image" accept="image/*" class="sr-only">
    <button type="button" id="icon-adjust" class="btn btn-brand-outline profile-edit-icon-button" @if(! $resident->image_path) hidden @endif>{{ __('app.residents.edit.picture_adjust') }}</button>
    <div id="icon-error" class="category-error" role="alert" hidden>{{ __('app.residents.edit.picture_unreadable') }}</div>
    @error('image') <div style="color:#c62828; font-size:.8rem;">{{ $message }}</div> @enderror
</div>
</form>

{{-- アイコンの切り抜き（丸い枠の中が、そのままアイコンになる） --}}
<div class="modal fade" id="cropModal" tabindex="-1" role="dialog" aria-labelledby="cropModalTitle" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width:360px;">
        <div class="modal-content" style="border-radius:12px; border:none;">
            <div class="modal-header" style="border-bottom:1px solid var(--border);">
                <h5 class="modal-title" id="cropModalTitle" style="font-weight:700;">{{ __('app.residents.edit.crop_title') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('app.residents.edit.crop_cancel') }}"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="crop-stage" class="crop-stage" tabindex="0" role="group" aria-label="{{ __('app.residents.edit.crop_hint') }}">
                    <img id="crop-image" alt="" draggable="false">
                </div>
                <div class="profile-edit-icon-note" style="text-align:center;">{{ __('app.residents.edit.crop_hint') }}</div>
                <div class="crop-zoom">
                    <span aria-hidden="true">−</span>
                    <input type="range" id="crop-zoom" min="1" max="4" step="0.01" value="1" aria-label="{{ __('app.residents.edit.crop_zoom') }}">
                    <span aria-hidden="true">＋</span>
                </div>
            </div>
            <div class="modal-footer" style="border-top:1px solid var(--border);">
                <button type="button" class="btn btn-brand-outline" data-dismiss="modal">{{ __('app.residents.edit.crop_cancel') }}</button>
                <button type="button" id="crop-apply" class="btn btn-brand">{{ __('app.residents.edit.crop_apply') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
    //アイコン画像の切り抜き：画像を選ぶと位置と大きさを決める画面が開き、決めた範囲だけの画像を作ってフォームから送信する
    (function () {
        const byId = (id) => document.getElementById(id);
        const input = byId('icon-input');
        const preview = byId('icon-preview');
        const status = byId('icon-status');
        const error = byId('icon-error');
        const adjust = byId('icon-adjust');
        const stage = byId('crop-stage');
        const image = byId('crop-image');
        const zoom = byId('crop-zoom');
        const apply = byId('crop-apply');

        const VIEW = 260;   //切り抜き画面の枠の大きさ（dashboard.cssの.crop-stageと同じ値）
        const OUTPUT = 512; //作成するアイコンの大きさ

        let source = preview.getAttribute('src'); //切り抜く元の画像（最初は登録済みのアイコン）
        let pending = null;      //選んだ直後で、まだ決定していない画像
        let previousFiles = [];  //キャンセルしたときに戻すための、決定済みの画像
        let previewUrl = null;
        let view = { zoom: 1, x: 0, y: 0 };      //x, y：枠の中心から画像の中心までのずれ
        let confirmed = { zoom: 1, x: 0, y: 0 }; //最後に決定した位置と大きさ

        const scale = () => Math.max(VIEW / image.naturalWidth, VIEW / image.naturalHeight) * view.zoom;

        //画像が枠から外れてすき間ができないように位置を直してから表示する
        function render() {
            const width = image.naturalWidth * scale();
            const height = image.naturalHeight * scale();
            const limit = (value, max) => Math.min(max, Math.max(-max, value));
            view.x = limit(view.x, (width - VIEW) / 2);
            view.y = limit(view.y, (height - VIEW) / 2);
            image.style.width = width + 'px';
            image.style.height = height + 'px';
            image.style.left = (VIEW - width) / 2 + view.x + 'px';
            image.style.top = (VIEW - height) / 2 + view.y + 'px';
            zoom.value = view.zoom;
        }

        //枠の中心を基準に拡大・縮小する
        function setZoom(value) {
            const next = Math.min(Number(zoom.max), Math.max(Number(zoom.min), value));
            view.x *= next / view.zoom;
            view.y *= next / view.zoom;
            view.zoom = next;
            render();
        }

        function setInputFiles(files) {
            const transfer = new DataTransfer();
            files.forEach((file) => transfer.items.add(file));
            input.files = transfer.files;
        }

        function open(src, start) {
            error.hidden = true;
            image.onload = function () {
                view = { ...start };
                render();
                $('#cropModal').modal('show');
            };
            //ブラウザで開けない形式の画像は、選択を取り消してエラーを表示する
            image.onerror = function () {
                error.hidden = false;
                cancel();
            };
            image.src = src;
        }

        function cancel() {
            if (!pending) return;
            URL.revokeObjectURL(pending);
            pending = null;
            setInputFiles(previousFiles);
        }

        input.addEventListener('change', function () {
            const file = input.files[0];
            //ファイル選択画面でキャンセルすると空になるブラウザがあるため、決定済みの画像に戻す
            if (!file) return setInputFiles(previousFiles);

            pending = URL.createObjectURL(file);
            open(pending, { zoom: 1, x: 0, y: 0 });
        });

        adjust.addEventListener('click', () => open(source, confirmed));
        $('#cropModal').on('hidden.bs.modal', cancel);

        //ドラッグで移動、2本指で拡大・縮小する
        const pointers = new Map();
        const distance = () => {
            const [a, b] = [...pointers.values()];
            return Math.hypot(a.x - b.x, a.y - b.y);
        };
        stage.addEventListener('pointerdown', function (event) {
            stage.setPointerCapture(event.pointerId);
            pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
        });
        stage.addEventListener('pointermove', function (event) {
            const last = pointers.get(event.pointerId);
            if (!last) return;

            const before = pointers.size === 2 ? distance() : 0;
            pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
            if (pointers.size === 2) {
                if (before > 0) setZoom(view.zoom * distance() / before);
            } else {
                view.x += event.clientX - last.x;
                view.y += event.clientY - last.y;
                render();
            }
        });
        ['pointerup', 'pointercancel'].forEach((name) => stage.addEventListener(name, (event) => pointers.delete(event.pointerId)));

        //マウスホイールと矢印キーでも操作できる
        stage.addEventListener('wheel', function (event) {
            event.preventDefault();
            setZoom(view.zoom * (event.deltaY < 0 ? 1.08 : 1 / 1.08));
        }, { passive: false });
        stage.addEventListener('keydown', function (event) {
            const move = { ArrowLeft: [-5, 0], ArrowRight: [5, 0], ArrowUp: [0, -5], ArrowDown: [0, 5] }[event.key];
            if (!move) return;
            event.preventDefault();
            view.x += move[0];
            view.y += move[1];
            render();
        });
        zoom.addEventListener('input', () => setZoom(Number(zoom.value)));

        //枠の中だけを正方形の画像にして、送信するファイルと差し替える
        apply.addEventListener('click', function () {
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = OUTPUT;
            const context = canvas.getContext('2d');
            context.fillStyle = '#fff'; //透明な部分は白にする（JPEGは透明を扱えないため）
            context.fillRect(0, 0, OUTPUT, OUTPUT);
            context.imageSmoothingQuality = 'high';

            const size = VIEW / scale();
            context.drawImage(image,
                (image.naturalWidth - size) / 2 - view.x / scale(),
                (image.naturalHeight - size) / 2 - view.y / scale(),
                size, size, 0, 0, OUTPUT, OUTPUT);

            apply.disabled = true;
            canvas.toBlob(function (blob) {
                apply.disabled = false;
                previousFiles = [new File([blob], 'icon.jpg', { type: 'image/jpeg' })];
                setInputFiles(previousFiles);

                if (pending) {
                    if (source && source.startsWith('blob:')) URL.revokeObjectURL(source);
                    source = pending; //「位置・大きさを調整」で、切り抜く前の画像からやり直せるようにする
                    pending = null;
                }
                confirmed = { ...view };

                if (previewUrl) URL.revokeObjectURL(previewUrl);
                previewUrl = URL.createObjectURL(blob);
                preview.src = previewUrl;
                preview.hidden = false;
                byId('icon-initial').hidden = true;
                adjust.hidden = false;
                status.textContent = status.dataset.selected;
                $('#cropModal').modal('hide');
            }, 'image/jpeg', 0.9);
        });
    })();
</script>
@endsection
