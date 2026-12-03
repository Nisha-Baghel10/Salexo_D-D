{{-- Rich-text editor (CKEditor 5 classic build, from CDN) for textareas with class "js-editor".
     The HTML is cleaned on the server (App\Services\LegalContent::clean) before saving. --}}
<style>
    .ck-editor__editable_inline { min-height: 360px; }
    .ck-content h2 { font-size: 1.35rem; } .ck-content h3 { font-size: 1.1rem; }
</style>
<script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
<script>
    document.querySelectorAll('textarea.js-editor').forEach(function (el) {
        if (!window.ClassicEditor) return; // CDN blocked: the plain textarea (HTML) still works
        el.removeAttribute('required');
        ClassicEditor.create(el, {
            toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', '|', 'undo', 'redo'],
            heading: { options: [
                { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                { model: 'heading2', view: 'h2', title: 'Section heading', class: 'ck-heading_heading2' },
                { model: 'heading3', view: 'h3', title: 'Sub heading', class: 'ck-heading_heading3' }
            ] }
        }).then(function (editor) {
            el.form.addEventListener('submit', function () { el.value = editor.getData(); });
        }).catch(function (e) { console.error(e); });
    });
</script>
