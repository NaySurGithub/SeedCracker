cmake_minimum_required(VERSION 3.16)
project(SeedCrackerEngine LANGUAGES C CXX)

# the world generation comes from Falcon, a 1:1 rewrite of the Bedrock server's
# a checkout beside SeedCracker is used when there is one, GitHub's otherwise
set(FALCON_DIR "${CMAKE_CURRENT_SOURCE_DIR}/../../Falcon" CACHE PATH "Falcon checkout")
if(NOT EXISTS "${FALCON_DIR}/Falcon.Server/CMakeLists.txt")
    include(FetchContent)
    FetchContent_Declare(falcon GIT_REPOSITORY https://github.com/Falcon-MC/Falcon.git GIT_TAG dev GIT_SHALLOW TRUE)
    FetchContent_Populate(falcon)
    set(FALCON_DIR "${falcon_SOURCE_DIR}")
endif()
add_subdirectory("${FALCON_DIR}" falcon EXCLUDE_FROM_ALL)

add_executable(seedcracker-engine src/main.cpp src/Locator.cpp src/Connection.cpp)
target_compile_features(seedcracker-engine PRIVATE cxx_std_20)
target_link_libraries(seedcracker-engine PRIVATE FalconCore)
if(WIN32 AND CMAKE_CXX_COMPILER_ID STREQUAL "GNU")
    target_sources(seedcracker-engine PRIVATE src/mingw/ImportStubs.c)
    # -mwindows: no console window opens beside the game when the plugin starts it
    target_link_options(seedcracker-engine PRIVATE -static -s -mwindows)
    target_link_libraries(seedcracker-engine PRIVATE ws2_32)
    # Falcon links zlib and openssl by name: they come from the toolchain's root path
    foreach(root ${CMAKE_FIND_ROOT_PATH})
        target_link_directories(seedcracker-engine PRIVATE "${root}/lib")
    endforeach()
endif()
