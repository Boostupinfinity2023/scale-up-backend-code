<?php 
namespace App\Services;
class History
{
    /**
     * Store History Log
     * -------------------------------------
     * Params Required:
     * explain_text   => description/history note
     * reference_to   => table or module reference
     * created_by     => user who triggered the action
     */
    public function store(array $data)
    {
        $referenceTo=$data['reference_to'];
        if ($referenceTo && strpos($referenceTo, '|') !== false) {
            [$refTo, $refId] = explode('|', $referenceTo, 2);
            $referenceTo = $refTo;
            $referenceId = is_numeric($refId) ? (int)$refId : $referenceId;
        }

        
        return \App\Models\History::create([
            'explain_text' => $data['explain_text'],
            'created_by'   => auth()->id(),
            'reference_to' => $referenceTo,
            'reference_id' => $referenceId,
        ]);
    }

}

/**
*
* End Class History
* 
**/ 