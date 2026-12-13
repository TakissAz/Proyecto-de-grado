Option Explicit

' Ejecuta el planificador de Laravel sin mostrar una consola de Windows.
Dim shell, scriptDirectory, scheduler

Set shell = CreateObject("WScript.Shell")
scriptDirectory = CreateObject("Scripting.FileSystemObject").GetParentFolderName(WScript.ScriptFullName)
scheduler = scriptDirectory & "\run-laravel-scheduler.cmd"

shell.Run "cmd.exe /c """ & scheduler & """", 0, True
