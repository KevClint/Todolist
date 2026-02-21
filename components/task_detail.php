<aside id="taskDetailPanel" class="fixed right-0 top-0 z-20 h-full w-full translate-x-full border-l border-gray-200 bg-white transition-transform duration-200 sm:w-[360px] md:static md:w-[360px] md:translate-x-0">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-gray-900">Task Details</h2>
            <button id="detailClose" type="button" class="rounded p-1 text-gray-500 hover:bg-gray-100 md:hidden" aria-label="Close details">
                <span class="material-symbols-rounded">close</span>
            </button>
        </div>

        <div class="space-y-4 overflow-y-auto px-5 py-4">
            <div>
                <label for="detailTitle" class="mb-1 block text-xs uppercase tracking-wide text-gray-500">Task</label>
                <input id="detailTitle" type="text" class="h-10 w-full rounded-md border border-gray-300 px-3 text-sm text-gray-800 outline-none ring-blue-600 focus:ring-2" placeholder="Task title">
            </div>

            <div>
                <label for="detailReminder" class="mb-1 block text-xs uppercase tracking-wide text-gray-500">Reminder</label>
                <input id="detailReminder" type="datetime-local" class="h-10 w-full rounded-md border border-gray-300 px-3 text-sm text-gray-800 outline-none ring-blue-600 focus:ring-2">
            </div>

            <div>
                <label for="detailDue" class="mb-1 block text-xs uppercase tracking-wide text-gray-500">Due date</label>
                <input id="detailDue" type="date" class="h-10 w-full rounded-md border border-gray-300 px-3 text-sm text-gray-800 outline-none ring-blue-600 focus:ring-2">
            </div>

            <div>
                <label for="detailNotes" class="mb-1 block text-xs uppercase tracking-wide text-gray-500">Notes</label>
                <textarea id="detailNotes" rows="8" class="w-full resize-none rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-800 outline-none ring-blue-600 focus:ring-2" placeholder="Add notes"></textarea>
            </div>

            <div class="flex gap-2 pt-1">
                <button id="detailSave" type="button" class="inline-flex flex-1 items-center justify-center rounded-md bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                    Save Changes
                </button>
                <button id="detailDelete" type="button" class="inline-flex items-center justify-center rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50">
                    Delete
                </button>
            </div>
        </div>
    </div>
</aside>
