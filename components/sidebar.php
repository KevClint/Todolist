<aside id="leftSidebar" class="fixed inset-y-0 left-0 z-30 w-72 -translate-x-full border-r border-gray-200 bg-white transition-transform duration-200 md:static md:translate-x-0">
    <div class="flex h-full flex-col">
        <div class="border-b border-gray-200 px-5 py-4">
            <p class="text-xs uppercase tracking-wide text-gray-500">Workspace</p>
            <p class="mt-1 text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($currentUser['full_name']); ?></p>
            <p class="mt-0.5 text-xs text-gray-500"><?php echo htmlspecialchars($currentUser['email']); ?></p>
        </div>

        <nav class="px-3 py-3">
            <?php foreach ($navItems as $item): ?>
                <?php $isActive = $view === $item['key']; ?>
                <a href="?view=<?php echo urlencode($item['key']); ?>" class="mb-1 flex items-center justify-between rounded-md px-2 py-2 text-sm transition-colors <?php echo $isActive ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100'; ?>">
                    <span class="flex items-center gap-2">
                        <span class="material-symbols-rounded text-[20px] <?php echo $isActive ? 'text-blue-600' : 'text-gray-500'; ?>"><?php echo htmlspecialchars($item['icon']); ?></span>
                        <span><?php echo htmlspecialchars($item['label']); ?></span>
                    </span>
                    <span class="text-xs text-gray-500"><?php echo (int)$item['count']; ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="border-t border-gray-200 px-5 py-3">
            <div class="mb-2 flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Lists</p>
                <button id="addListButton" type="button" class="rounded p-1 text-gray-500 hover:bg-gray-100" aria-label="Add list">
                    <span class="material-symbols-rounded text-[18px]">add</span>
                </button>
            </div>
            <div class="space-y-1">
                <?php foreach ($customLists as $list): ?>
                    <a href="?view=list&list_id=<?php echo (int)$list['id']; ?>" class="flex items-center justify-between rounded-md px-2 py-2 text-sm transition-colors <?php echo $list['active'] ? 'bg-gray-100 text-gray-900' : 'text-gray-700 hover:bg-gray-100'; ?>">
                        <span class="truncate"><?php echo htmlspecialchars($list['name']); ?></span>
                        <span class="text-xs text-gray-500"><?php echo (int)$list['count']; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="mt-auto border-t border-gray-200 px-5 py-3">
            <a href="logout.php" class="flex items-center gap-2 rounded-md px-2 py-2 text-sm text-gray-700 hover:bg-gray-100">
                <span class="material-symbols-rounded text-gray-500">logout</span>
                Sign out
            </a>
        </div>
    </div>
</aside>

<div id="sidebarBackdrop" class="fixed inset-0 z-20 hidden bg-gray-900/20 md:hidden"></div>
