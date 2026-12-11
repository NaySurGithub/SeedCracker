/*
 * Falcon's objects call these through __imp_ pointers, the way a function from a dll is called, but the engine
 * links wasmtime and the C runtime statically. lld makes the pointers itself; GNU ld, the linker of the MinGW
 * toolchains without lld support, needs them spelled out.
 */
#include <stdarg.h>
#include <stdio.h>

void *wasi_config_new(void);
void wasi_config_delete(void *);
int wasi_config_preopen_dir(void *, const char *, const char *, int, int);
void wasi_config_set_stdout_custom(void *, void *, void *, void *);
void wasi_config_set_stderr_custom(void *, void *, void *, void *);

void *__imp_wasi_config_new = (void *) wasi_config_new;
void *__imp_wasi_config_delete = (void *) wasi_config_delete;
void *__imp_wasi_config_preopen_dir = (void *) wasi_config_preopen_dir;
void *__imp_wasi_config_set_stdout_custom = (void *) wasi_config_set_stdout_custom;
void *__imp_wasi_config_set_stderr_custom = (void *) wasi_config_set_stderr_custom;
void *__imp__vsnprintf = (void *) _vsnprintf;
