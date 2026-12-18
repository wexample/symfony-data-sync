<?php

namespace Wexample\SymfonyDataSync\Interface;

/**
 * A remote whose listing may leave some items out for a run without them
 * being gone — a part it could not read then, or one it holds back while it
 * settles: a linked item it says unread is left as it stands, neither
 * unlinked nor compared, until a run reads it again (SyncPlanner::plan).
 */
interface PartiallyReadRemoteAdapterInterface extends RemoteAdapterInterface
{
    /**
     * Whether an item absent from the last listing was left out unread rather
     * than gone. Asked after list(), of that listing.
     */
    public function isUnread(string $id): bool;
}
