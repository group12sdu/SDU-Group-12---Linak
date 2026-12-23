# Generated Cmake Pico project file

cmake_minimum_required(VERSION 3.13)

set(CMAKE_C_STANDARD 11)
set(CMAKE_CXX_STANDARD 17)
set(CMAKE_EXPORT_COMPILE_COMMANDS ON)

# Initialise pico_sdk from installed location
# (note this can come from environment, CMake cache etc)

# == DO NOT EDIT THE FOLLOWING LINES for the Raspberry Pi Pico VS Code Extension to work ==
if(WIN32)
    set(USERHOME $ENV{USERPROFILE})
else()
    set(USERHOME $ENV{HOME})
endif()
set(sdkVersion 2.3.1)
set(toolchainVersion 15_2_Rel1)
set(picotoolVersion 2.3.1)
set(picoVscode ${USERHOME}/.pico-sdk/cmake/pico-vscode.cmake)
if (EXISTS ${picoVscode})
    include(${picoVscode})
endif()
# ====================================================================================
set(PICO_BOARD pico_w CACHE STRING "Board type")

# Pull in Raspberry Pi Pico SDK (must be before project)
include(pico_sdk_import.cmake)

project(HerdingModeRemote C CXX ASM)

# Initialise the Raspberry Pi Pico SDK
pico_sdk_init()

# Add executable. Default name is the project name, version 0.1

add_executable(HerdingModeRemote HerdingModeRemote.cpp
                ./Software/Menu.cpp
                ./Software/RequestInitializer.cpp
                ./Hardware/button.cpp
                ./Hardware/buzzer.cpp
                ./Hardware/led.cpp
                ./Hardware/potentiometer.cpp
                ./Hardware/i2c_bus.cpp
                ./Hardware/display.cpp
                ./Network/example_http_client_util.c
                ./Network/wifi_module.cpp
                ./Hardware/rgb_led.cpp
                ./Hardware/feedback.cpp)

pico_generate_pio_header(HerdingModeRemote
        ${CMAKE_CURRENT_LIST_DIR}/Hardware/ws2812.pio
)                
pico_set_program_name(HerdingModeRemote "HerdingModeRemote")
pico_set_program_version(HerdingModeRemote "0.1")

# Modify the below lines to enable/disable output over UART/USB
pico_enable_stdio_uart(HerdingModeRemote 1)
pico_enable_stdio_usb(HerdingModeRemote 0)

# Add the standard library to the build
target_link_libraries(HerdingModeRemote
        pico_stdlib)

# Add the standard include files to the build
target_include_directories(HerdingModeRemote PRIVATE
        ${CMAKE_CURRENT_LIST_DIR}
)

# Add any user requested libraries
target_link_libraries(HerdingModeRemote 
        hardware_adc
        hardware_i2c
        pico_cyw43_arch_lwip_threadsafe_background
        pico_lwip_http
        pico_lwip_mbedtls
        pico_mbedtls
        hardware_pio
        hardware_clocks
        )

pico_add_extra_outputs(HerdingModeRemote)

include(${CMAKE_CURRENT_LIST_DIR}/wifi.cmake)
target_compile_definitions(HerdingModeRemote PRIVATE
        WIFI_SSID="${WIFI_SSID}"
        WIFI_PASSWORD="${WIFI_PASSWORD}"
)
include(${CMAKE_CURRENT_LIST_DIR}/room.cmake)
target_compile_definitions(HerdingModeRemote PRIVATE
        ROOM="${ROOM}"
)
include(${CMAKE_CURRENT_LIST_DIR}/host.cmake)
target_compile_definitions(HerdingModeRemote PRIVATE
        HOST="${HOST}"
        PORT=${PORT}
)