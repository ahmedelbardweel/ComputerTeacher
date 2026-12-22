    <dialog id="confirm-delete" class="m-auto w-[min(90vw,400px)] p-7 rounded-card border border-line backdrop:bg-black/30" aria-labelledby="delete-title">
        <h2 id="delete-title" class="ds-section-title">تأكيد الحذف</h2>
        <p class="my-4 break-words">هل تريد حذف «<span data-target></span>» نهائيًا؟ لا يمكن التراجع عن الحذف.</p>
        <form method="post" class="flex gap-3">
            @csrf
            @method('DELETE')
            <x-ui.button variant="neutral" autofocus onclick="this.closest('dialog').close()">إلغاء</x-ui.button>
            <button type="submit" class="ds-focus bg-danger text-white rounded-control px-5 cursor-pointer">تأكيد الحذف</button>
        </form>
    </dialog>
    <script>
        const dialog = document.getElementById('confirm-delete');
        document.querySelectorAll('[data-delete]').forEach(button => {
            button.addEventListener('click', () => {
                dialog.querySelector('[data-target]').textContent = button.dataset.name;
                dialog.querySelector('form').action = button.dataset.delete;
                dialog.showModal();
            });
        });
    </script>

